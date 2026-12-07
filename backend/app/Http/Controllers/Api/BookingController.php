<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\BookingConfirmation;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\EmailLog;
use App\Models\Payment;
use App\Models\Vehicle;
use App\Support\SecurityLogger;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Booking::with(['customer', 'vehicle.category', 'rental', 'payments']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('pickup_date', '>=', $request->date('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('pickup_date', '<=', $request->date('date_to'));
        }

        if ($request->filled('search')) {
            $search = '%' . $request->string('search')->trim() . '%';
            $query->where(function ($q) use ($search) {
                $q->where('reference_code', 'like', $search)
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', $search)
                            ->orWhere('email', 'like', $search);
                    });
            });
        }

        return response()->json($query->orderByDesc('id')->get());
    }

    public function store(Request $request): JsonResponse
    {
        if ($request->filled('website')) {
            SecurityLogger::log(
                $request,
                'booking_spam_blocked',
                'Blocked automated booking submission via honeypot field.',
                'warning',
                null,
                $request->input('email')
            );

            return response()->json([
                'message' => 'Booking submission rejected.',
            ], 422);
        }

        $validated = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            'contact_number' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255'],
            'pickup_date' => ['required', 'date', 'after_or_equal:' . now()->subMinutes(5)->toDateTimeString()],
            'return_date' => ['required', 'date', 'after:pickup_date'],
            'terms_accepted' => ['required', 'accepted'],
            'downpayment_amount' => ['required', 'numeric', 'min:500'],
            'downpayment_method' => ['required', Rule::in(['cash', 'gcash', 'card'])],
        ]);

        $vehicle = Vehicle::findOrFail($validated['vehicle_id']);
        $pickupDate = Carbon::parse($validated['pickup_date']);
        $returnDate = Carbon::parse($validated['return_date']);

        if ($vehicle->status === 'maintenance' || $vehicle->maintenances()->where('status', 'ongoing')->exists()) {
            return response()->json([
                'message' => 'This vehicle is currently under maintenance and cannot be booked.',
            ], 422);
        }

        if ($this->hasOverlappingBooking($vehicle->id, $pickupDate, $returnDate)) {
            return response()->json([
                'message' => 'Vehicle is already reserved for the selected pickup and return schedule. Please choose another available date or time.',
            ], 422);
        }

        $totalDays = max(1, (int) ceil($pickupDate->diffInMinutes($returnDate) / 1440));
        $dailyRate = (float) $vehicle->daily_rate;
        $totalAmount = round($totalDays * $dailyRate, 2);
        $downpaymentAmount = round((float) $validated['downpayment_amount'], 2);

        if ($downpaymentAmount > $totalAmount) {
            return response()->json([
                'message' => 'Downpayment cannot exceed the total booking amount of PHP ' . number_format($totalAmount, 2) . '.',
            ], 422);
        }

        $booking = DB::transaction(function () use ($validated, $vehicle, $pickupDate, $returnDate, $totalDays, $dailyRate, $totalAmount, $downpaymentAmount) {
            $customer = Customer::updateOrCreate(
                ['email' => strtolower($validated['email'])],
                [
                    'name' => $validated['name'],
                    'address' => $validated['address'],
                    'contact_number' => $validated['contact_number'],
                ]
            );

            $booking = Booking::create([
                'reference_code' => $this->generateReferenceCode(),
                'customer_id' => $customer->id,
                'vehicle_id' => $vehicle->id,
                'pickup_date' => $pickupDate,
                'return_date' => $returnDate,
                'total_days' => $totalDays,
                'daily_rate' => $dailyRate,
                'total_amount' => $totalAmount,
                'status' => 'pending',
            ]);

            Payment::create([
                'booking_id' => $booking->id,
                'amount' => $downpaymentAmount,
                'type' => 'deposit',
                'method' => $validated['downpayment_method'],
                'receipt_number' => $this->generatePaymentReceiptNumber(),
                'paid_at' => now(),
            ]);

            return $booking;
        });

        $booking->load(['customer', 'vehicle.category', 'payments']);
        $booking->setAttribute('receipt_token', $this->generateReceiptToken($booking));

        return response()->json($booking, 201);
    }

    public function show(Booking $booking): JsonResponse
    {
        $booking->load(['customer', 'vehicle.category', 'rental.releasedBy', 'payments', 'emailLogs']);

        return response()->json($booking);
    }

    public function receipt(Request $request, string $referenceCode): JsonResponse
    {
        $booking = Booking::with(['customer', 'vehicle.category', 'payments'])
            ->where('reference_code', strtoupper(trim($referenceCode)))
            ->firstOrFail();

        $providedToken = (string) $request->query('token', '');
        $expectedToken = $this->generateReceiptToken($booking);
        $isAdmin = (bool) $request->user('sanctum')?->isAdmin();
        $isVerified = $isAdmin || ($providedToken !== '' && hash_equals($expectedToken, $providedToken));

        $payload = $booking->toArray();
        $payload['privacy_masked'] = ! $isVerified;

        if (! $isVerified && isset($payload['customer'])) {
            $payload['customer'] = $this->maskCustomerPii($payload['customer']);
        }

        return response()->json($payload);
    }

    public function track(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reference_code' => ['required', 'string'],
            'email' => ['required', 'email'],
        ]);

        $booking = $this->findVerifiedBooking($validated['reference_code'], $validated['email']);

        if (! $booking) {
            return response()->json([
                'message' => 'No booking found matching that reference code and email.',
            ], 404);
        }

        $booking->setAttribute('receipt_token', $this->generateReceiptToken($booking));

        return response()->json($booking);
    }

    public function customerCancel(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reference_code' => ['required', 'string'],
            'email' => ['required', 'email'],
            'cancellation_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $booking = $this->findVerifiedBooking($validated['reference_code'], $validated['email']);

        if (! $booking) {
            return response()->json([
                'message' => 'No booking found matching that reference code and email.',
            ], 404);
        }

        if ($error = $this->cancellableError($booking)) {
            return response()->json(['message' => $error], 422);
        }

        $reason = isset($validated['cancellation_reason']) && trim($validated['cancellation_reason']) !== ''
            ? 'Cancelled by customer: ' . trim($validated['cancellation_reason'])
            : 'Cancelled by customer via Track Booking.';

        $this->executeCancellation($booking, $reason, true, null);

        $booking->load(['customer', 'vehicle.category', 'rental', 'payments']);
        $booking->setAttribute('receipt_token', $this->generateReceiptToken($booking));

        $this->sendBookingEmail(
            $booking,
            "Car Rental Booking Cancelled - {$booking->reference_code}"
        );

        SecurityLogger::log(
            $request,
            'booking_cancelled_by_customer',
            "Customer cancelled booking {$booking->reference_code}.",
            'warning',
            null,
            $booking->customer?->email,
            ['booking_id' => $booking->id, 'cancellation_reason' => $booking->cancellation_reason]
        );

        return response()->json($booking);
    }

    public function customerExtend(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reference_code' => ['required', 'string'],
            'email' => ['required', 'email'],
            'new_return_date' => ['required', 'date'],
        ]);

        $booking = $this->findVerifiedBooking($validated['reference_code'], $validated['email']);

        if (! $booking) {
            return response()->json([
                'message' => 'No booking found matching that reference code and email.',
            ], 404);
        }

        if (in_array($booking->status, ['cancelled', 'completed'], true) || $booking->rental?->status === 'returned') {
            return response()->json([
                'message' => 'Only active, pending, or confirmed bookings can be extended.',
            ], 422);
        }

        if ($booking->vehicle->status === 'maintenance') {
            return response()->json([
                'message' => 'Cannot extend booking while this vehicle is under maintenance.',
            ], 422);
        }

        $newReturnDate = Carbon::parse($validated['new_return_date']);

        if ($newReturnDate->lte($booking->return_date)) {
            return response()->json([
                'message' => 'New return date must be later than the current scheduled return date.',
            ], 422);
        }

        if ($this->hasOverlappingBooking($booking->vehicle_id, $booking->pickup_date, $newReturnDate, $booking->id)) {
            return response()->json([
                'message' => 'Cannot extend: this vehicle is already reserved by another customer for the selected dates.',
            ], 422);
        }

        $newTotalDays = max(1, (int) ceil($booking->pickup_date->diffInMinutes($newReturnDate) / 1440));
        $newTotalAmount = round($newTotalDays * (float) $booking->daily_rate, 2);

        $booking->update([
            'return_date' => $newReturnDate,
            'total_days' => $newTotalDays,
            'total_amount' => $newTotalAmount,
        ]);

        $booking->load(['customer', 'vehicle.category', 'rental', 'payments']);
        $booking->setAttribute('receipt_token', $this->generateReceiptToken($booking));

        if ($booking->status === 'confirmed') {
            $this->sendBookingEmail(
                $booking,
                "Car Rental Booking Extended - {$booking->reference_code}"
            );
        }

        SecurityLogger::log(
            $request,
            'booking_extended_by_customer',
            "Customer extended booking {$booking->reference_code} return date to {$newReturnDate->format('M d, Y h:i A')}.",
            'info',
            null,
            $booking->customer?->email,
            [
                'booking_id' => $booking->id,
                'new_return_date' => $newReturnDate->toIso8601String(),
                'new_total_days' => $newTotalDays,
                'new_total_amount' => $newTotalAmount,
            ]
        );

        return response()->json($booking);
    }

    public function confirm(Request $request, Booking $booking): JsonResponse
    {
        if ($booking->status !== 'pending') {
            return response()->json([
                'message' => 'Only pending bookings can be confirmed.',
            ], 422);
        }

        if ($this->hasOverlappingBooking($booking->vehicle_id, $booking->pickup_date, $booking->return_date, $booking->id)) {
            return response()->json([
                'message' => 'Cannot confirm: another booking already occupies this date and time slot.',
            ], 422);
        }

        $booking->update(['status' => 'confirmed']);

        $booking->load(['customer', 'vehicle.category']);

        $this->sendBookingEmail(
            $booking,
            "Car Rental Booking Confirmed - {$booking->reference_code}"
        );

        SecurityLogger::log(
            $request,
            'booking_confirmed',
            "Confirmed booking {$booking->reference_code} for {$booking->customer?->name}.",
            'info',
            $request->user(),
            null,
            ['booking_id' => $booking->id]
        );

        return response()->json($booking);
    }

    public function cancel(Request $request, Booking $booking): JsonResponse
    {
        if ($error = $this->cancellableError($booking)) {
            return response()->json(['message' => $error], 422);
        }

        $validated = $request->validate([
            'cancellation_reason' => ['nullable', 'string', 'max:1000'],
            'issue_refund' => ['sometimes', 'boolean'],
            'refund_method' => ['nullable', Rule::in(['cash', 'gcash', 'card'])],
        ]);

        $reason = isset($validated['cancellation_reason']) && trim($validated['cancellation_reason']) !== ''
            ? trim($validated['cancellation_reason'])
            : null;

        $this->executeCancellation(
            $booking,
            $reason,
            ! empty($validated['issue_refund']),
            $validated['refund_method'] ?? null
        );

        $booking->load(['customer', 'vehicle.category', 'payments']);

        $this->sendBookingEmail(
            $booking,
            "Car Rental Booking Cancelled - {$booking->reference_code}"
        );

        SecurityLogger::log(
            $request,
            'booking_cancelled',
            "Cancelled booking {$booking->reference_code}" . (! empty($validated['issue_refund']) ? ' with simulated refund' : '') . '.',
            'warning',
            $request->user(),
            null,
            [
                'booking_id' => $booking->id,
                'issue_refund' => ! empty($validated['issue_refund']),
                'cancellation_reason' => $booking->cancellation_reason,
            ]
        );

        return response()->json($booking);
    }

    private function findVerifiedBooking(string $referenceCode, string $email): ?Booking
    {
        return Booking::with(['customer', 'vehicle.category', 'rental', 'payments'])
            ->where('reference_code', strtoupper(trim($referenceCode)))
            ->whereHas('customer', function ($query) use ($email) {
                $query->whereRaw('LOWER(email) = ?', [strtolower(trim($email))]);
            })
            ->first();
    }

    private function cancellableError(Booking $booking): ?string
    {
        if (in_array($booking->status, ['cancelled', 'completed'], true)) {
            return 'This booking cannot be cancelled.';
        }

        if ($booking->rental && $booking->rental->status !== 'returned') {
            return 'Cannot cancel a booking with an active rental.';
        }

        return null;
    }

    private function executeCancellation(
        Booking $booking,
        ?string $reason,
        bool $issueRefund,
        ?string $refundMethod
    ): void {
        DB::transaction(function () use ($booking, $reason, $issueRefund, $refundMethod) {
            $booking->update([
                'status' => 'cancelled',
                'cancellation_reason' => $reason,
            ]);

            if ($issueRefund) {
                $netPaid = round((float) $booking->payments()->sum('amount'), 2);
                if ($netPaid > 0) {
                    $defaultMethod = $booking->payments()->latest('id')->value('method') ?? 'cash';
                    Payment::create([
                        'booking_id' => $booking->id,
                        'amount' => -$netPaid,
                        'type' => 'refund',
                        'method' => $refundMethod ?? $defaultMethod,
                        'receipt_number' => $this->generatePaymentReceiptNumber('RFD'),
                        'paid_at' => now(),
                    ]);
                }
            }

            if ($booking->vehicle->status === 'booked') {
                $hasOtherActiveBooking = Booking::where('vehicle_id', $booking->vehicle_id)
                    ->where('id', '!=', $booking->id)
                    ->where('status', 'confirmed')
                    ->exists();

                if (! $hasOtherActiveBooking) {
                    $booking->vehicle->update(['status' => 'available']);
                }
            }
        });
    }

    private function generateReceiptToken(Booking $booking): string
    {
        $email = strtolower((string) $booking->customer?->email);

        return hash_hmac('sha256', $booking->reference_code . '|' . $email, (string) config('app.key'));
    }

    private function maskCustomerPii(array $customer): array
    {
        $email = (string) ($customer['email'] ?? '');
        if (str_contains($email, '@')) {
            [$local, $domain] = explode('@', $email, 2);
            $prefix = substr($local, 0, min(2, strlen($local)));
            $customer['email'] = $prefix . str_repeat('*', max(3, strlen($local) - strlen($prefix))) . '@' . $domain;
        }

        $phone = (string) ($customer['contact_number'] ?? '');
        if (strlen($phone) > 4) {
            $customer['contact_number'] = str_repeat('*', strlen($phone) - 4) . substr($phone, -4);
        }

        if (! empty($customer['address'])) {
            $customer['address'] = 'Hidden for privacy (verify via Track Booking)';
        }

        return $customer;
    }

    private function hasOverlappingBooking(int $vehicleId, Carbon $pickupDate, Carbon $returnDate, ?int $excludeBookingId = null): bool
    {
        $hasBookingConflict = Booking::where('vehicle_id', $vehicleId)
            ->overlappingSchedule($pickupDate, $returnDate, $excludeBookingId)
            ->exists();

        if ($hasBookingConflict) {
            return true;
        }

        // Also block immediate pickups if an active rental has not yet been returned
        if ($pickupDate->lte(now()->addMinutes(5))) {
            return Booking::where('vehicle_id', $vehicleId)
                ->when($excludeBookingId, fn ($q) => $q->where('id', '!=', $excludeBookingId))
                ->where('status', '!=', 'cancelled')
                ->whereHas('rental', fn ($rq) => $rq->whereNull('date_in'))
                ->where('pickup_date', '<=', $returnDate->copy()->addDays(Booking::RETURN_BUFFER_DAYS)->endOfDay())
                ->exists();
        }

        return false;
    }

    private function generateReferenceCode(): string
    {
        $datePart = now()->format('Ymd');

        do {
            $code = 'BK-' . $datePart . '-' . strtoupper(Str::random(4));
        } while (Booking::where('reference_code', $code)->exists());

        return $code;
    }

    private function generatePaymentReceiptNumber(string $prefix = 'RCP'): string
    {
        $datePart = now()->format('Ymd');

        do {
            $number = $prefix . '-' . $datePart . '-' . strtoupper(Str::random(4));
        } while (Payment::where('receipt_number', $number)->exists());

        return $number;
    }

    private function sendBookingEmail(Booking $booking, string $subject): void
    {
        $recipient = $booking->customer->email;
        $status = 'sent';

        try {
            Mail::to($recipient)->send(new BookingConfirmation($booking, $subject));
        } catch (\Throwable $e) {
            $status = 'failed';
            Log::error('Booking confirmation email failed', [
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
