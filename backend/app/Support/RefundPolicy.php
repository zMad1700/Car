<?php

namespace App\Support;

use App\Models\Booking;
use Carbon\Carbon;

class RefundPolicy
{
    public const FULL_REFUND_HOURS = 48;
    public const PARTIAL_REFUND_HOURS = 24;

    /**
     * Evaluate the fair cancellation & refund policy for a booking:
     * - Pending booking (not yet confirmed) OR >= 48 hours before pickup: 100% full refund
     * - Confirmed booking cancelled 24 to 48 hours before pickup: 50% partial refund
     * - Confirmed booking cancelled < 24 hours before pickup: 0% non-refundable
     */
    public static function evaluate(Booking $booking, ?Carbon $at = null): array
    {
        $now = $at ?? now();
        $grossPaid = round(
            (float) $booking->payments()->where('type', '!=', 'refund')->sum('amount'),
            2
        );
        $alreadyRefunded = round(
            abs((float) $booking->payments()->where('type', 'refund')->sum('amount')),
            2
        );
        $netPaid = round(max(0, $grossPaid - $alreadyRefunded), 2);

        $hoursBeforePickup = $booking->pickup_date
            ? round($now->diffInMinutes($booking->pickup_date, false) / 60, 2)
            : 0.0;

        if ($booking->status === 'pending') {
            $percentage = 100;
            $tier = 'Full Refund (100% — Cancelled before confirmation)';
        } elseif ($hoursBeforePickup >= self::FULL_REFUND_HOURS) {
            $percentage = 100;
            $tier = 'Full Refund (100% — Cancelled 48+ hours before pickup)';
        } elseif ($hoursBeforePickup >= self::PARTIAL_REFUND_HOURS) {
            $percentage = 50;
            $tier = 'Partial Refund (50% — Cancelled 24–48 hours before pickup)';
        } else {
            $percentage = 0;
            $tier = 'Non-Refundable (0% — Cancelled less than 24 hours before pickup)';
        }

        $refundableAmount = round($netPaid * ($percentage / 100), 2);

        return [
            'amount_paid' => $netPaid,
            'refundable_amount' => $refundableAmount,
            'refund_percentage' => $percentage,
            'policy_tier' => $tier,
            'hours_before_pickup' => $hoursBeforePickup,
            'is_refundable' => $refundableAmount > 0,
        ];
    }
}
