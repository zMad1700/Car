<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Vehicle;
use App\Support\MaintenanceScheduler;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class VehicleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        MaintenanceScheduler::syncExpired();

        $query = Vehicle::with([
            'category',
            'activeMaintenance',
            'bookings' => function ($q) {
                $q->whereIn('status', ['pending', 'confirmed'])
                    ->where('return_date', '>=', now())
                    ->select('id', 'vehicle_id', 'status', 'pickup_date', 'return_date')
                    ->orderBy('pickup_date');
            },
        ]);

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('transmission')) {
            $query->where('transmission', $request->string('transmission'));
        }

        if ($request->filled('search')) {
            $search = '%' . $request->string('search')->trim() . '%';
            $query->where(function ($q) use ($search) {
                $q->where('brand', 'like', $search)
                    ->orWhere('model', 'like', $search)
                    ->orWhere('plate_number', 'like', $search);
            });
        }

        if ($request->filled('pickup_date') && $request->filled('return_date')) {
            $pickup = Carbon::parse($request->input('pickup_date'));
            $return = Carbon::parse($request->input('return_date'));

            $query->where('status', '!=', 'maintenance')
                ->whereDoesntHave('maintenances', fn ($mq) => $mq->where('status', 'ongoing'))
                ->whereDoesntHave('bookings', function ($bq) use ($pickup, $return) {
                    $bq->overlappingSchedule($pickup, $return);
                });
        }

        $vehicles = $query->orderByDesc('id')->get();

        return response()->json($vehicles);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateVehicle($request);

        foreach (['image', 'interior_image', 'interior_image_2'] as $field) {
            if ($request->hasFile($field)) {
                $validated[$field] = $request->file($field)->store('vehicles', 'public');
            }
        }

        $validated['status'] = $validated['status'] ?? 'available';

        $vehicle = Vehicle::create($validated);
        $vehicle->refresh()->load(['category', 'activeMaintenance']);

        return response()->json($vehicle, 201);
    }

    public function show(Vehicle $vehicle): JsonResponse
    {
        MaintenanceScheduler::syncExpired();
        $vehicle->refresh()->load(['category', 'maintenances', 'activeMaintenance']);

        return response()->json($vehicle);
    }

    /**
     * Publicly return non-PII reserved booking slots for a vehicle's availability calendar.
     */
    public function availability(Vehicle $vehicle): JsonResponse
    {
        MaintenanceScheduler::syncExpired();
        $vehicle->refresh()->load('activeMaintenance');

        $activeMaintenance = $vehicle->activeMaintenance;
        $maintenanceBlocked = $vehicle->status === 'maintenance' || $activeMaintenance !== null;

        $reservedSlots = Booking::where('vehicle_id', $vehicle->id)
            ->where(function ($q) {
                $q->whereIn('status', ['pending', 'confirmed'])
                    ->orWhereHas('rental', fn ($rq) => $rq->whereNull('date_in'));
            })
            ->where(function ($q) {
                $q->where('return_date', '>=', now()->subDays(Booking::RETURN_BUFFER_DAYS)->startOfDay())
                    ->orWhereHas('rental', fn ($rq) => $rq->whereNull('date_in'));
            })
            ->orderBy('pickup_date')
            ->get(['id', 'status', 'pickup_date', 'return_date'])
            ->map(function (Booking $b) {
                return [
                    'id' => $b->id,
                    'status' => $b->status,
                    'pickup_date' => $b->pickup_date?->toIso8601String(),
                    'return_date' => $b->return_date?->toIso8601String(),
                    'blocked_until' => $b->effectiveBlockedUntil()->toIso8601String(),
                ];
            })
            ->values();

        return response()->json([
            'vehicle' => [
                'id' => $vehicle->id,
                'brand' => $vehicle->brand,
                'model' => $vehicle->model,
                'year' => $vehicle->year,
                'plate_number' => $vehicle->plate_number,
                'daily_rate' => $vehicle->daily_rate,
                'status' => $vehicle->status,
                'next_available_at' => $activeMaintenance?->scheduled_available_at?->toIso8601String(),
            ],
            'buffer_days' => Booking::RETURN_BUFFER_DAYS,
            'maintenance_blocked' => $maintenanceBlocked,
            'maintenance_available_at' => $activeMaintenance?->scheduled_available_at?->toIso8601String(),
            'active_maintenance' => $activeMaintenance ? [
                'id' => $activeMaintenance->id,
                'description' => $activeMaintenance->description,
                'date_started' => $activeMaintenance->date_started?->toIso8601String(),
                'scheduled_available_at' => $activeMaintenance->scheduled_available_at?->toIso8601String(),
            ] : null,
            'reserved_slots' => $reservedSlots,
        ]);
    }

    public function update(Request $request, Vehicle $vehicle): JsonResponse
    {
        $validated = $this->validateVehicle($request, $vehicle->id);

        foreach (['image', 'interior_image', 'interior_image_2'] as $field) {
            if ($request->hasFile($field)) {
                $this->deleteStoredImage($vehicle->{$field});
                $validated[$field] = $request->file($field)->store('vehicles', 'public');
            }
        }

        $vehicle->update($validated);

        if (($validated['status'] ?? null) === 'available') {
            $vehicle->maintenances()
                ->where('status', 'ongoing')
                ->update([
                    'status' => 'done',
                    'date_finished' => now(),
                ]);
        }

        $vehicle->load(['category', 'activeMaintenance']);

        return response()->json($vehicle);
    }

    public function destroy(Vehicle $vehicle): JsonResponse
    {
        if ($vehicle->bookings()->exists()) {
            return response()->json([
                'message' => 'Cannot delete a vehicle with existing bookings.',
            ], 422);
        }

        $this->deleteStoredImage($vehicle->image);
        $this->deleteStoredImage($vehicle->interior_image);
        $this->deleteStoredImage($vehicle->interior_image_2);

        $vehicle->delete();

        return response()->json([
            'message' => 'Vehicle deleted successfully.',
        ]);
    }

    private function deleteStoredImage(?string $path): void
    {
        if ($path && ! Str::startsWith($path, 'images/')) {
            Storage::disk('public')->delete($path);
        }
    }

    private function validateVehicle(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'category_id' => ['required', 'exists:vehicle_categories,id'],
            'plate_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('vehicles', 'plate_number')->ignore($ignoreId),
            ],
            'brand' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'year' => ['required', 'integer', 'min:1990', 'max:2100'],
            'color' => ['required', 'string', 'max:50'],
            'transmission' => ['required', Rule::in(['manual', 'automatic'])],
            'seats' => ['required', 'integer', 'min:1', 'max:30'],
            'daily_rate' => ['required', 'numeric', 'min:0'],
            'status' => ['sometimes', Rule::in(['available', 'booked', 'rented', 'maintenance'])],
            'image' => ['nullable', 'image', 'max:2048'],
            'interior_image' => ['nullable', 'image', 'max:2048'],
            'interior_image_2' => ['nullable', 'image', 'max:2048'],
        ]);
    }
}
