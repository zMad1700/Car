<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RefundRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'payment_id',
        'amount_paid',
        'refundable_amount',
        'refund_percentage',
        'policy_tier',
        'payment_method',
        'status',
        'customer_reason',
        'admin_notes',
        'reviewed_by',
        'reviewed_at',
        'refunded_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_paid' => 'decimal:2',
            'refundable_amount' => 'decimal:2',
            'refund_percentage' => 'integer',
            'reviewed_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
