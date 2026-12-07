<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\RentalReturned;
use App\Models\Booking;
use App\Models\EmailLog;
use App\Models\Maintenance;
use App\Models\Rental;
use App\Support\SecurityLogger;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class RentalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Rental::with(['booking.customer', 'booking.vehicle.category', 'releasedBy']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return response()->json($query->orderByDesc('id')->get());
    }

    public function release(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'booking_id' => ['required', 'exists:bookings,id'],
            'date_out' => ['required', 'date'],
            'odometer_out' => ['required', 'integer', 'min:0'],
            'remarks' => ['nullable', 'string'],
            'pickup_inspection_photo' => ['nullable', 'image', 'max:5120'],
        ]);

        $booking = Booking::with(['vehicle', 'rental'])->findOrFail($validated['booking_id']);

        if ($booking->rental) {
            return response()->json([
                'message' => 'This booking has already been released as a rental.',
            ], 422);
        }

        if ($booking->status !== 'confirmed') {
            return response()->json([
                'message' => 'Only confirmed bookings can be released.',
            ], 422);
        }

        if ($booking->vehicle->status === 'maintenance') {
            return response()->json([
                'message' => 'Cannot release a vehicle currently under maintenance.',
            ], 422);
        }

        $pickupPhotoPath = $request->hasFile('pickup_inspection_photo')
            ? $request->file('pickup_inspection_photo')->store('inspections', 'public')
            : null;

        $rental = DB::transaction(function () use ($validated, $booking, $request, $pickupPhotoPath) {
            $rental = Rental::create([
                'booking_id' => $booking->id,
                'released_by' => $request->user()->id,
                'date_out' => Carbon::parse($validated['date_out']),
                'odometer_out' => $validated['odometer_out'],
                'penalty_amount' => 0,
                'remarks' => $validated['remarks'] ?? null,
                'pickup_inspection_photo' => $pickupPhotoPath,
                'status' => 'active',
            ]);

            $booking->vehicle->update(['status' => 'rented']);

            return $rental;
        });

        $rental->load(['booking.customer', 'booking.vehicle.category', 'releasedBy']);

        SecurityLogger::log(
            $request,
            'rental_released',
            "Released vehicle for booking {$booking->reference_code}.",
            'info',
            $request->user(),
            null,
            ['booking_id' => $booking->id, 'rental_id' => $rental->id]
        );

        return response()->json($rental, 201);
    }

    public function returnVehicle(Request $request, Rental $rental): JsonResponse
    {
        if ($rental->status === 'returned') {
            return response()->json([
                'message' => 'This rental has already been returned.',
            ], 422);
        }

        if ($rental->status === 'pending_return' && ! $request->user()?->isAdmin()) {
            return response()->json([
                'message' => 'This return is already pending administrator approval.',
            ], 422);
        }

        $validated = $request->validate([
            'date_in' => ['required', 'date', 'after_or_equal:' . $rental->date_out->toDateTimeString()],
            'odometer_in' => ['required', 'integer', 'min:' . $rental->odometer_out],
            'remarks' => ['nullable', 'string'],
            'return_inspection_photo' => ['nullable', 'image', 'max:5120'],
        ]);

        $rental->load(['booking.vehicle', 'booking.customer']);
        $dateIn = Carbon::parse($validated['date_in']);
        $scheduledReturn = $rental->booking->return_date;

        $penaltyAmount = 0;
        if ($dateIn->gt($scheduledReturn)) {
            $lateDays = max(1, (int) ceil($scheduledReturn->diffInMinutes($dateIn) / 1440));
            $penaltyAmount = round($lateDays * (float) $rental->booking->daily_rate, 2);
        }

        $returnPhotoPath = $rental->return_inspection_photo;
        if ($request->hasFile('return_inspection_photo')) {
            if ($returnPhotoPath) {
                Storage::disk('public')->delete($returnPhotoPath);
            }
            $returnPhotoPath = $request->file('return_inspection_photo')->store('inspections', 'public');
        }

        $isAdmin = (bool) $request->user()?->isAdmin();

        $rental->update([
            'date_in' => $dateIn,
            'odometer_in' => $validated['odometer_in'],
            'penalty_amount' => $penaltyAmount,
            'remarks' => $validated['remarks'] ?? $rental->remarks,
            'return_inspection_photo' => $returnPhotoPath,
            'status' => $isAdmin ? 'returned' : 'pending_return',
        ]);

        if ($isAdmin) {
            $this->finalizeReturnedRental($rental, $validated['remarks'] ?? null);
            $this->sendReturnThankYouEmail($rental);

            SecurityLogger::log(
                $request,
                'rental_returned',
                "Admin confirmed return for booking {$rental->booking->reference_code}" . ($penaltyAmount > 0 ? ' (Penalty: PHP ' . number_format($penaltyAmount, 2) . ')' : '') . '.',
                $penaltyAmount > 0 ? 'warning' : 'info',
                $request->user(),
                null,
                ['booking_id' => $rental->booking_id, 'rental_id' => $rental->id, 'penalty_amount' => $penaltyAmount]
            );
        } else {
            SecurityLogger::log(
                $request,
                'rental_return_submitted',
                "Employee submitted return for booking {$rental->booking->reference_code} (pending admin approval).",
                'info',
                $request->user(),
                null,
                ['booking_id' => $rental->booking_id, 'rental_id' => $rental->id, 'penalty_amount' => $penaltyAmount]
            );
        }

        $rental->load(['booking.customer', 'booking.vehicle.category', 'releasedBy']);

        return response()->json($rental);
    }

    /**
     * Admin-only approval for a pending return: marks returned/completed, creates maintenance, and emails customer.
     */
    public function approveReturn(Request $request, Rental $rental): JsonResponse
    {
        if ($rental->status === 'returned') {
            return response()->json([
                'message' => 'This rental has already been approved and returned.',
            ], 422);
        }

        if ($rental->status !== 'pending_return') {
            return response()->json([
                'message' => 'Only rentals awaiting return approval can be approved here.',
            ], 422);
        }

        $validated = $request->validate([
            'remarks' => ['nullable', 'string'],
        ]);

        $rental->load(['booking.vehicle', 'booking.customer']);

        if (isset($validated['remarks']) && trim($validated['remarks']) !== '') {
            $rental->remarks = trim($validated['remarks']);
        }

        $rental->status = 'returned';
        $rental->save();

        $this->finalizeReturnedRental($rental, $rental->remarks);
        $this->sendReturnThankYouEmail($rental);

        SecurityLogger::log(
            $request,
            'rental_return_approved',
            "Admin approved return for booking {$rental->booking->reference_code} and sent return thank-you email.",
            (float) $rental->penalty_amount > 0 ? 'warning' : 'info',
            $request->user(),
            null,
            ['booking_id' => $rental->booking_id, 'rental_id' => $rental->id, 'penalty_amount' => $rental->penalty_amount]
        );

        $rental->load(['booking.customer', 'booking.vehicle.category', 'releasedBy']);

        return response()->json($rental);
    }

    public function updateStatus(Request $request, Rental $rental): JsonResponse
    {
        if (in_array($rental->status, ['returned', 'pending_return'], true)) {
            return response()->json([
                'message' => 'Cannot change status once a return has been submitted or completed.',
            ], 422);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'overdue'])],
            'remarks' => ['nullable', 'string'],
        ]);

        $previousStatus = $rental->status;
        $rental->update([
            'status' => $validated['status'],
            'remarks' => array_key_exists('remarks', $validated) && $validated['remarks'] !== null
                ? $validated['remarks']
                : $rental->remarks,
        ]);

        $rental->load(['booking.customer', 'booking.vehicle.category', 'releasedBy']);

        SecurityLogger::log(
            $request,
            'rental_status_updated',
            "Updated rental #{$rental->id} status from {$previousStatus} to {$rental->status}.",
            'info',
            $request->user(),
            null,
            ['rental_id' => $rental->id, 'from' => $previousStatus, 'to' => $rental->status]
        );

        return response()->json($rental);
    }

    public function uploadInspectionPhotos(Request $request, Rental $rental): JsonResponse
    {
        $request->validate([
            'pickup_inspection_photo' => ['nullable', 'image', 'max:5120', 'required_without:return_inspection_photo'],
            'return_inspection_photo' => ['nullable', 'image', 'max:5120', 'required_without:pickup_inspection_photo'],
        ]);

        $updates = [];

        foreach (['pickup_inspection_photo', 'return_inspection_photo'] as $field) {
            if ($request->hasFile($field)) {
                if ($rental->{$field}) {
                    Storage::disk('public')->delete($rental->{$field});
                }
                $updates[$field] = $request->file($field)->store('inspections', 'public');
            }
        }

        $rental->update($updates);
        $rental->load(['booking.customer', 'booking.vehicle.category', 'releasedBy']);

        SecurityLogger::log(
            $request,
            'inspection_photo_uploaded',
            "Uploaded inspection photo(s) for rental #{$rental->id}.",
            'info',
            $request->user(),
            null,
            ['rental_id' => $rental->id, 'fields' => array_keys($updates)]
        );

        return response()->json($rental);
    }

    private function finalizeReturnedRental(Rental $rental, ?string $remarks): void
    {
        DB::transaction(function () use ($rental, $remarks) {
            $rental->booking->update(['status' => 'completed']);

            $vehicle = $rental->booking->vehicle;
            $vehicle->update(['status' => 'maintenance']);

            $description = "Post-rental inspection ({$rental->booking->reference_code})";
            if (! empty($remarks)) {
                $description .= " — {$remarks}";
            }

            if (! $vehicle->maintenances()->where('status', 'ongoing')->exists()) {
                Maintenance::create([
                    'vehicle_id' => $vehicle->id,
                    'description' => $description,
                    'cost' => 0,
                    'date_started' => now()->toDateString(),
                    'date_finished' => null,
                    'status' => 'ongoing',
                ]);
            }
        });
    }

    private function sendReturnThankYouEmail(Rental $rental): void
    {
        $booking = $rental->booking;
        $recipient = $booking?->customer?->email;
        if (! $recipient) {
            return;
        }

        $subject = "Car Rental Vehicle Returned - Thank You! ({$booking->reference_code})";
        $status = 'sent';

        try {
            Mail::to($recipient)->send(new RentalReturned($rental));
        } catch (\Throwable $e) {
            $status = 'failed';
            Log::error('Rental return email failed', [
                'rental_id' => $rental->id,
                'booking_id' => $booking->id,
                'recipient' => $recipient,
                'error' => $e->getMessage(),
            ]);
        }

        EmailLog::create([
            'booking_id' => $booking->id,
            'sent_to' => $recipient,
            'subject' => $subject,
            'status' => $status,
            'sent_at' => now(),
        ]);
    }
}
