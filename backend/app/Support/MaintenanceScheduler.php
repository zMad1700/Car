<?php

namespace App\Support;

use App\Models\Maintenance;
use App\Models\Rental;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;

class MaintenanceScheduler
{
    /**
     * Automatically complete any ongoing maintenance records whose admin-scheduled
     * availability timestamp has been reached, and restore affected vehicles to available.
     */
    public static function syncExpired(): int
    {
        $now = now();

        $expired = Maintenance::with('vehicle')
            ->where('status', 'ongoing')
            ->whereNotNull('scheduled_available_at')
            ->where('scheduled_available_at', '<=', $now)
            ->get();

        if ($expired->isEmpty()) {
            return 0;
        }

        $completedCount = 0;

        DB::transaction(function () use ($expired, &$completedCount) {
            $affectedVehicles = [];

            foreach ($expired as $record) {
                $record->update([
                    'status' => 'done',
                    'date_finished' => $record->scheduled_available_at,
                ]);
                $completedCount++;

                if ($record->vehicle) {
                    $affectedVehicles[$record->vehicle->id] = $record->vehicle;
                }
            }

            foreach ($affectedVehicles as $vehicle) {
                self::syncVehicleStatus($vehicle);
            }
        });

        return $completedCount;
    }

    /**
     * Keep a vehicle's status consistent with its ongoing maintenance logs.
     */
    public static function syncVehicleStatus(Vehicle $vehicle): void
    {
        $hasOngoing = $vehicle->maintenances()
            ->where('status', 'ongoing')
            ->exists();

        if ($hasOngoing) {
            if ($vehicle->status !== 'maintenance') {
                $vehicle->update(['status' => 'maintenance']);
            }

            return;
        }

        if ($vehicle->status === 'maintenance') {
            $hasActiveRental = Rental::whereHas('booking', fn ($q) => $q->where('vehicle_id', $vehicle->id))
                ->whereIn('status', ['active', 'overdue'])
                ->whereNull('date_in')
                ->exists();

            $vehicle->update([
                'status' => $hasActiveRental ? 'rented' : 'available',
            ]);
        }
    }
}
