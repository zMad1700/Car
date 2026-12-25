<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\RentalReturned;
use App\Models\Booking;
use App\Models\Maintenance;
use App\Models\Rental;
use App\Support\BookingMailer;
use App\Support\MaintenanceScheduler;
use App\Support\SecurityLogger;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class RentalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        MaintenanceScheduler::syncExpired();

        $query = Rental::with(['booking.customer', 'booking.vehicle.category', 'booking.vehicle.activeMaintenance', 'releasedBy']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return response()->json($query->orderByDesc('id')->get());
    }

    public function release(Request $request): JsonResponse
    {
        MaintenanceScheduler::syncExpired();

        $validated = $request->validate([
            'booking_id' => ['required', 'exists:bookings,id'],
            'date_out' => ['required', 'date'],
            'odometer_out' => ['required', 'integer', 'min:0'],
            'remarks' => ['nullable', 'string'],
            'pickup_inspection_photo' => ['nullable', 'image', 'max:5120'],
        ]);

        $booking = Booking::with(['vehicle', 'rental', 'payments'])->findOrFail($validated['booking_id']);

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

        $grossPaid = round((float) $booking->payments->where('type', '!=', 'refund')->sum('amount'), 2);
        $refunded = round(abs((float) $booking->payments->where('type', 'refund')->sum('amount')), 2);
        $netPaid = round(max(0, $grossPaid - $refunded), 2);
        $totalRequired = round((float) $booking->total_amount, 2);
        $remainingBalance = round(max(0, $totalRequired - $netPaid), 2);

        if ($remainingBalance > 0) {
            return response()->json([
                'message' => 'Cannot release vehicle: full rental payment is required before release. Paid PHP '
                    . number_format($netPaid, 2) . ' of PHP ' . number_format($totalRequired, 2)
                    . ' (Remaining balance: PHP ' . number_format($remainingBalance, 2) . ').',
                'total_amount' => $totalRequired,
                'total_paid' => $netPaid,
                'remaining_balance' => $remainingBalance,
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
            'scheduled_available_at' => ['nullable', 'date', 'after:date_in', 'after:now'],
        ]);

        $rental->load(['booking.vehicle', 'booking.customer']);
        $dateIn = Carbon::parse($validated['date_in']);
        $scheduledReturn = $rental->booking->return_date;
        $isAdmin = (bool) $request->user()?->isAdmin();

        if (! $isAdmin && ! empty($validated['scheduled_available_at'])) {
            return response()->json([
                'message' => 'Only administrators can schedule when a vehicle becomes available again.',
            ], 403);
        }

        $scheduledAvailableAt = ($isAdmin && ! empty($validated['scheduled_available_at']))
            ? Carbon::parse($validated['scheduled_available_at'])
            : null;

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

        $rental->update([
            'date_in' => $dateIn,
            'odometer_in' => $validated['odometer_in'],
            'penalty_amount' => $penaltyAmount,
            'remarks' => $validated['remarks'] ?? $rental->remarks,
            'return_inspection_photo' => $returnPhotoPath,
            'status' => $isAdmin ? 'returned' : 'pending_return',
        ]);

        if ($isAdmin) {
            $this->finalizeReturnedRental($rental, $validated['remarks'] ?? null, $scheduledAvailableAt);
            $this->sendReturnThankYouEmail($rental);

            SecurityLogger::log(
                $request,
                'rental_returned',
                "Admin confirmed return for booking {$rental->booking->reference_code}" . ($penaltyAmount > 0 ? ' (Penalty: PHP ' . number_format($penaltyAmount, 2) . ')' : '') . '.',
                $penaltyAmount > 0 ? 'warning' : 'info',
                $request->user(),
                null,
                [
                    'booking_id' => $rental->booking_id,
                    'rental_id' => $rental->id,
                    'penalty_amount' => $penaltyAmount,
                    'scheduled_available_at' => $scheduledAvailableAt?->toIso8601String(),
                ]
            );
        } else {
            // Immediately place returned vehicle under maintenance while awaiting admin approval & schedule
            $this->ensurePostRentalMaintenance($rental, $validated['remarks'] ?? null, null);

            SecurityLogger::log(
                $request,
                'rental_return_submitted',
                "Employee submitted return for booking {$rental->booking->reference_code} (pending admin approval; vehicle placed under maintenance).",
                'info',
                $request->user(),
                null,
                ['booking_id' => $rental->booking_id, 'rental_id' => $rental->id, 'penalty_amount' => $penaltyAmount]
            );
        }

        $rental->load(['booking.customer', 'booking.vehicle.category', 'booking.vehicle.activeMaintenance', 'releasedBy']);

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

        $minAvailableAfter = ($rental->date_in ?? $rental->date_out)->toDateTimeString();

        $validated = $request->validate([
            'remarks' => ['nullable', 'string'],
            'scheduled_available_at' => ['nullable', 'date', 'after:' . $minAvailableAfter, 'after:now'],
        ]);

        $rental->load(['booking.vehicle', 'booking.customer']);

        if (isset($validated['remarks']) && trim($validated['remarks']) !== '') {
            $rental->remarks = trim($validated['remarks']);
        }

        $scheduledAvailableAt = ! empty($validated['scheduled_available_at'])
            ? Carbon::parse($validated['scheduled_available_at'])
            : null;

        $rental->status = 'returned';
        $rental->save();

        $this->finalizeReturnedRental($rental, $rental->remarks, $scheduledAvailableAt);
        $this->sendReturnThankYouEmail($rental);

        SecurityLogger::log(
            $request,
            'rental_return_approved',
            "Admin approved return for booking {$rental->booking->reference_code} and sent return thank-you email.",
            (float) $rental->penalty_amount > 0 ? 'warning' : 'info',
            $request->user(),
            null,
            [
                'booking_id' => $rental->booking_id,
                'rental_id' => $rental->id,
                'penalty_amount' => $rental->penalty_amount,
                'scheduled_available_at' => $scheduledAvailableAt?->toIso8601String(),
            ]
        );

        $rental->load(['booking.customer', 'booking.vehicle.category', 'booking.vehicle.activeMaintenance', 'releasedBy']);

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

    private function finalizeReturnedRental(Rental $rental, ?string $remarks, ?Carbon $scheduledAvailableAt = null): void
    {
        DB::transaction(function () use ($rental, $remarks, $scheduledAvailableAt) {
            $rental->booking->update(['status' => 'completed']);
            $this->ensurePostRentalMaintenance($rental, $remarks, $scheduledAvailableAt);
        });
    }

    private function ensurePostRentalMaintenance(Rental $rental, ?string $remarks, ?Carbon $scheduledAvailableAt = null): void
    {
        $vehicle = $rental->booking->vehicle;
        $vehicle->update(['status' => 'maintenance']);

        $description = "Post-rental inspection ({$rental->booking->reference_code})";
        if (! empty($remarks)) {
            $description .= " — {$remarks}";
        }

        $startedAt = $rental->date_in ?? now();

        $existingForBooking = $vehicle->maintenances()
            ->where('status', 'ongoing')
            ->where('booking_id', $rental->booking_id)
            ->first();

        if ($existingForBooking) {
            $updates = [
                'description' => $description,
                'date_started' => $startedAt,
            ];
            if ($scheduledAvailableAt !== null) {
                $updates['scheduled_available_at'] = $scheduledAvailableAt;
            }
            $existingForBooking->update($updates);

            return;
        }

        if (! $vehicle->maintenances()->where('status', 'ongoing')->exists()) {
            Maintenance::create([
                'vehicle_id' => $vehicle->id,
                'booking_id' => $rental->booking_id,
                'description' => $description,
                'cost' => 0,
                'date_started' => $startedAt,
                'date_finished' => null,
                'scheduled_available_at' => $scheduledAvailableAt,
                'status' => 'ongoing',
            ]);
        }
    }

    private function sendReturnThankYouEmail(Rental $rental): void
    {
        $booking = $rental->booking;
        $recipient = $booking?->customer?->email;
        if (! $recipient) {
            return;
        }

        BookingMailer::send(
            new RentalReturned($rental),
            $booking->id,
            $recipient,
            "Car Rental Vehicle Returned - Thank You! ({$booking->reference_code})",
            ['rental_id' => $rental->id]
        );
    }
}
