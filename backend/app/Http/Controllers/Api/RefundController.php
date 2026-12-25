<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\RefundStatusUpdated;
use App\Models\Payment;
use App\Models\RefundRequest;
use App\Support\BookingMailer;
use App\Support\SecurityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RefundController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = RefundRequest::with([
            'booking.customer',
            'booking.vehicle.category',
            'booking.payments',
            'payment',
            'reviewer:id,name,email,role',
        ]);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $refunds = $query->orderByDesc('id')->get();

        return response()->json([
            'summary' => [
                'total' => $refunds->count(),
                'pending' => $refunds->where('status', 'pending')->count(),
                'approved' => $refunds->where('status', 'approved')->count(),
                'rejected' => $refunds->where('status', 'rejected')->count(),
                'non_refundable' => $refunds->where('status', 'non_refundable')->count(),
                'total_refunded' => round((float) $refunds->where('status', 'approved')->sum('refundable_amount'), 2),
            ],
            'refunds' => $refunds,
        ]);
    }

    public function approve(Request $request, RefundRequest $refund): JsonResponse
    {
        if ($refund->status !== 'pending') {
            return response()->json([
                'message' => 'Only pending refund requests can be approved.',
            ], 422);
        }

        $maxRefundable = (float) $refund->amount_paid;

        $validated = $request->validate([
            'approved_amount' => ['nullable', 'numeric', 'min:0.01', 'max:' . $maxRefundable],
            'payment_method' => ['nullable', Rule::in(['cash', 'gcash', 'card'])],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $approvedAmount = isset($validated['approved_amount'])
            ? round((float) $validated['approved_amount'], 2)
            : round((float) $refund->refundable_amount, 2);

        if ($approvedAmount <= 0) {
            return response()->json([
                'message' => 'Approved refund amount must be greater than PHP 0.00.',
            ], 422);
        }

        $method = $validated['payment_method'] ?? $refund->payment_method ?? 'gcash';
        $notes = isset($validated['admin_notes']) && trim($validated['admin_notes']) !== ''
            ? trim($validated['admin_notes'])
            : null;

        DB::transaction(function () use ($refund, $approvedAmount, $method, $notes, $request) {
            $refundPayment = Payment::create([
                'booking_id' => $refund->booking_id,
                'amount' => -$approvedAmount,
                'type' => 'refund',
                'method' => $method,
                'receipt_number' => $this->generateRefundReceiptNumber(),
                'paid_at' => now(),
            ]);

            $refund->update([
                'payment_id' => $refundPayment->id,
                'refundable_amount' => $approvedAmount,
                'payment_method' => $method,
                'status' => 'approved',
                'admin_notes' => $notes,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'refunded_at' => now(),
            ]);
        });

        $refund->refresh()->load([
            'booking.customer',
            'booking.vehicle.category',
            'booking.payments',
            'payment',
            'reviewer:id,name,email,role',
        ]);

        SecurityLogger::log(
            $request,
            'refund_approved',
            "Approved refund of PHP " . number_format($approvedAmount, 2) . " for booking {$refund->booking?->reference_code} via " . strtoupper($method) . '.',
            'info',
            $request->user(),
            $refund->booking?->customer?->email,
            ['refund_request_id' => $refund->id, 'booking_id' => $refund->booking_id, 'amount' => $approvedAmount]
        );

        $this->notifyCustomer($refund);

        return response()->json($refund);
    }

    public function reject(Request $request, RefundRequest $refund): JsonResponse
    {
        if ($refund->status !== 'pending') {
            return response()->json([
                'message' => 'Only pending refund requests can be rejected.',
            ], 422);
        }

        $validated = $request->validate([
            'admin_notes' => ['required', 'string', 'max:1000'],
        ]);

        $refund->update([
            'status' => 'rejected',
            'admin_notes' => trim($validated['admin_notes']),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $refund->refresh()->load([
            'booking.customer',
            'booking.vehicle.category',
            'booking.payments',
            'payment',
            'reviewer:id,name,email,role',
        ]);

        SecurityLogger::log(
            $request,
            'refund_rejected',
            "Rejected refund request for booking {$refund->booking?->reference_code}.",
            'warning',
            $request->user(),
            $refund->booking?->customer?->email,
            ['refund_request_id' => $refund->id, 'booking_id' => $refund->booking_id, 'admin_notes' => $refund->admin_notes]
        );

        $this->notifyCustomer($refund);

        return response()->json($refund);
    }

    private function notifyCustomer(RefundRequest $refund): void
    {
        $recipient = $refund->booking?->customer?->email;
        if (! $recipient) {
            return;
        }

        $ref = $refund->booking->reference_code;
        $label = $refund->status === 'approved' ? 'Approved' : 'Update';

        BookingMailer::send(
            new RefundStatusUpdated($refund),
            $refund->booking_id,
            $recipient,
            "Car Rental Refund {$label} - {$ref}",
            ['refund_request_id' => $refund->id]
        );
    }

    private function generateRefundReceiptNumber(): string
    {
        $datePart = now()->format('Ymd');

        do {
            $number = 'RFD-' . $datePart . '-' . strtoupper(Str::random(4));
        } while (Payment::where('receipt_number', $number)->exists());

        return $number;
    }
}
