<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Rental extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'released_by',
        'date_out',
        'date_in',
        'odometer_out',
        'odometer_in',
        'penalty_amount',
        'remarks',
        'pickup_inspection_photo',
        'return_inspection_photo',
        'status',
    ];

    protected $appends = [
        'pickup_inspection_photo_url',
        'return_inspection_photo_url',
    ];

    protected function casts(): array
    {
        return [
            'date_out' => 'datetime',
            'date_in' => 'datetime',
            'odometer_out' => 'integer',
            'odometer_in' => 'integer',
            'penalty_amount' => 'decimal:2',
        ];
    }

    protected function pickupInspectionPhotoUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->resolvePhotoUrl($this->pickup_inspection_photo),
        );
    }

    protected function returnInspectionPhotoUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->resolvePhotoUrl($this->return_inspection_photo),
        );
    }

    private function resolvePhotoUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        return url('/storage/' . ltrim($path, '/'));
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function releasedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }
}
