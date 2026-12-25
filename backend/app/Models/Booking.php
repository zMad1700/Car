<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    use HasFactory;

    public const RETURN_BUFFER_DAYS = 1;

    protected $fillable = [
        'reference_code',
        'customer_id',
        'vehicle_id',
        'pickup_date',
        'return_date',
        'total_days',
        'daily_rate',
        'total_amount',
        'status',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'pickup_date' => 'datetime',
            'return_date' => 'datetime',
            'total_days' => 'integer',
            'daily_rate' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function rental(): HasOne
    {
        return $this->hasOne(Rental::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function emailLogs(): HasMany
    {
        return $this->hasMany(EmailLog::class);
    }

    public function refundRequests(): HasMany
    {
        return $this->hasMany(RefundRequest::class);
    }

    public function latestRefundRequest(): HasOne
    {
        return $this->hasOne(RefundRequest::class)->latestOfMany('id');
    }

    /**
     * Post-return turnaround window: e.g., return on the 9th blocks through the end of the 10th; 11th onwards is open.
     */
    public function effectiveBlockedUntil(): Carbon
    {
        return $this->return_date->copy()->addDays(self::RETURN_BUFFER_DAYS)->endOfDay();
    }

    public function scopeOverlappingSchedule(
        Builder $query,
        Carbon $pickupDate,
        Carbon $returnDate,
        ?int $excludeBookingId = null
    ): Builder {
        $existingCutoff = $pickupDate->copy()->subDays(self::RETURN_BUFFER_DAYS)->startOfDay();
        $newBlockedUntil = $returnDate->copy()->addDays(self::RETURN_BUFFER_DAYS)->endOfDay();

        return $query
            ->when($excludeBookingId, fn ($q) => $q->where('id', '!=', $excludeBookingId))
            ->where(function ($q) {
                $q->whereIn('status', ['pending', 'confirmed'])
                    ->orWhereHas('rental', fn ($rq) => $rq->whereNull('date_in'));
            })
            ->where('pickup_date', '<=', $newBlockedUntil)
            ->where('return_date', '>=', $existingCutoff);
    }
}
