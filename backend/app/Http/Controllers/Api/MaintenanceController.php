<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Maintenance;
use App\Support\MaintenanceScheduler;
use App\Support\SecurityLogger;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MaintenanceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        MaintenanceScheduler::syncExpired();

        $query = Maintenance::with(['vehicle.category', 'booking']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('vehicle_id')) {
            $query->where('vehicle_id', $request->integer('vehicle_id'));
        }

        return response()->json($query->orderByDesc('date_started')->orderByDesc('id')->get());
    }

    public function store(Request $request): JsonResponse
    {
        MaintenanceScheduler::syncExpired();

        $validated = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'description' => ['required', 'string'],
            'cost' => ['required', 'numeric', 'min:0'],
            'date_started' => ['required', 'date'],
            'date_finished' => ['nullable', 'date', 'after_or_equal:date_started'],
            'scheduled_available_at' => ['nullable', 'date', 'after:date_started'],
            'status' => ['sometimes', Rule::in(['ongoing', 'done'])],
        ]);

        $status = $validated['status'] ?? 'ongoing';
        $isAdmin = (bool) $request->user()?->isAdmin();

        if (! $isAdmin && ($status === 'done' || ! empty($validated['scheduled_available_at']))) {
            return response()->json([
                'message' => 'Only administrators can schedule availability or mark maintenance as completed.',
            ], 403);
        }

        $dateStarted = Carbon::parse($validated['date_started']);
        $scheduledAvailableAt = ! empty($validated['scheduled_available_at'])
            ? Carbon::parse($validated['scheduled_available_at'])
            : null;

        if ($status === 'ongoing' && $scheduledAvailableAt && $scheduledAvailableAt->lte(now())) {
            return response()->json([
                'message' => 'Scheduled available date and time must be in the future, or mark the maintenance as done to make the vehicle available now.',
                'errors' => [
                    'scheduled_available_at' => ['Scheduled available date and time must be in the future.'],
                ],
            ], 422);
        }

        $dateFinished = $status === 'done'
            ? (! empty($validated['date_finished']) ? Carbon::parse($validated['date_finished']) : now())
            : null;

        $maintenance = DB::transaction(function () use ($validated, $status, $dateStarted, $dateFinished, $scheduledAvailableAt) {
            $record = Maintenance::create([
                'vehicle_id' => $validated['vehicle_id'],
                'description' => $validated['description'],
                'cost' => $validated['cost'],
                'date_started' => $dateStarted,
                'date_finished' => $dateFinished,
                'scheduled_available_at' => $status === 'ongoing' ? $scheduledAvailableAt : null,
                'status' => $status,
            ]);

            MaintenanceScheduler::syncVehicleStatus($record->vehicle);

            return $record;
        });

        $maintenance->load(['vehicle.category', 'booking']);

        SecurityLogger::log(
            $request,
            'maintenance_created',
            "Logged maintenance for {$maintenance->vehicle?->brand} {$maintenance->vehicle?->model} ({$maintenance->vehicle?->plate_number}).",
            'info',
            $request->user(),
            null,
            [
                'maintenance_id' => $maintenance->id,
                'vehicle_id' => $maintenance->vehicle_id,
                'status' => $maintenance->status,
                'scheduled_available_at' => $maintenance->scheduled_available_at?->toIso8601String(),
            ]
        );

        return response()->json($maintenance, 201);
    }

    public function update(Request $request, Maintenance $maintenance): JsonResponse
    {
        MaintenanceScheduler::syncExpired();
        $maintenance->refresh();

        $validated = $request->validate([
            'vehicle_id' => ['sometimes', 'exists:vehicles,id'],
            'description' => ['required', 'string'],
            'cost' => ['required', 'numeric', 'min:0'],
            'date_started' => ['required', 'date'],
            'date_finished' => ['nullable', 'date', 'after_or_equal:date_started'],
            'scheduled_available_at' => ['nullable', 'date', 'after:date_started'],
            'status' => ['required', Rule::in(['ongoing', 'done'])],
        ]);

        $isAdmin = (bool) $request->user()?->isAdmin();
        $incomingScheduled = array_key_exists('scheduled_available_at', $validated) && ! empty($validated['scheduled_available_at'])
            ? Carbon::parse($validated['scheduled_available_at'])
            : null;

        $isChangingScheduled = array_key_exists('scheduled_available_at', $validated)
            && ($incomingScheduled?->toIso8601String() !== $maintenance->scheduled_available_at?->toIso8601String());

        if (! $isAdmin && ($validated['status'] === 'done' || $isChangingScheduled)) {
            return response()->json([
                'message' => 'Only administrators can schedule availability or mark a vehicle as available.',
            ], 403);
        }

        $dateStarted = Carbon::parse($validated['date_started']);

        if ($validated['status'] === 'ongoing' && $incomingScheduled && $incomingScheduled->lte(now())) {
            return response()->json([
                'message' => 'Scheduled available date and time must be in the future, or click Set Available Now.',
                'errors' => [
                    'scheduled_available_at' => ['Scheduled available date and time must be in the future.'],
                ],
            ], 422);
        }

        $dateFinished = $validated['status'] === 'done'
            ? (! empty($validated['date_finished']) ? Carbon::parse($validated['date_finished']) : now())
            : null;

        $updatePayload = [
            'vehicle_id' => $validated['vehicle_id'] ?? $maintenance->vehicle_id,
            'description' => $validated['description'],
            'cost' => $validated['cost'],
            'date_started' => $dateStarted,
            'date_finished' => $dateFinished,
            'status' => $validated['status'],
        ];

        if ($validated['status'] === 'ongoing') {
            if (array_key_exists('scheduled_available_at', $validated)) {
                $updatePayload['scheduled_available_at'] = $incomingScheduled;
            }
        } elseif ($validated['status'] === 'done' && array_key_exists('scheduled_available_at', $validated)) {
            $updatePayload['scheduled_available_at'] = $incomingScheduled;
        }

        DB::transaction(function () use ($maintenance, $updatePayload) {
            $previousVehicle = $maintenance->vehicle;
            $maintenance->update($updatePayload);
            $maintenance->refresh();

            MaintenanceScheduler::syncVehicleStatus($maintenance->vehicle);
            if ($previousVehicle->id !== $maintenance->vehicle_id) {
                MaintenanceScheduler::syncVehicleStatus($previousVehicle);
            }
        });

        $maintenance->load(['vehicle.category', 'booking']);

        SecurityLogger::log(
            $request,
            $maintenance->status === 'done' ? 'maintenance_completed' : 'maintenance_updated',
            $maintenance->status === 'done'
                ? "Completed maintenance for {$maintenance->vehicle?->brand} {$maintenance->vehicle?->model} ({$maintenance->vehicle?->plate_number}) — vehicle marked available."
                : "Updated maintenance schedule for {$maintenance->vehicle?->brand} {$maintenance->vehicle?->model} ({$maintenance->vehicle?->plate_number}).",
            'info',
            $request->user(),
            null,
            [
                'maintenance_id' => $maintenance->id,
                'vehicle_id' => $maintenance->vehicle_id,
                'status' => $maintenance->status,
                'scheduled_available_at' => $maintenance->scheduled_available_at?->toIso8601String(),
            ]
        );

        return response()->json($maintenance);
    }

    public function destroy(Maintenance $maintenance): JsonResponse
    {
        DB::transaction(function () use ($maintenance) {
            $vehicle = $maintenance->vehicle;
            $maintenance->delete();
            MaintenanceScheduler::syncVehicleStatus($vehicle);
        });

        return response()->json([
            'message' => 'Maintenance record deleted successfully.',
        ]);
    }
}
