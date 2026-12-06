<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Maintenance;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function income(Request $request): JsonResponse
    {
        $query = Payment::with(['booking.customer', 'booking.vehicle']);

        if ($request->filled('date_from')) {
            $query->whereDate('paid_at', '>=', $request->date('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('paid_at', '<=', $request->date('date_to'));
        }

        $payments = $query->orderByDesc('paid_at')->get();

        return response()->json([
            'total_income' => (float) $payments->sum('amount'),
            'by_type' => [
                'deposit' => (float) $payments->where('type', 'deposit')->sum('amount'),
                'rental' => (float) $payments->where('type', 'rental')->sum('amount'),
                'penalty' => (float) $payments->where('type', 'penalty')->sum('amount'),
                'refund' => (float) $payments->where('type', 'refund')->sum('amount'),
            ],
            'by_method' => [
                'cash' => (float) $payments->where('method', 'cash')->sum('amount'),
                'gcash' => (float) $payments->where('method', 'gcash')->sum('amount'),
                'card' => (float) $payments->where('method', 'card')->sum('amount'),
            ],
            'payments' => $payments,
        ]);
    }

    public function mostRentedVehicles(Request $request): JsonResponse
    {
        $basis = $request->input('basis', 'completed');
        $statuses = $basis === 'confirmed_and_completed'
            ? ['confirmed', 'completed']
            : ['completed'];

        $vehicles = Vehicle::with('category')
            ->withCount([
                'bookings as rental_count' => function ($query) use ($statuses) {
                    $query->whereIn('status', $statuses);
                },
            ])
            ->withSum([
                'bookings as total_revenue' => function ($query) use ($statuses) {
                    $query->whereIn('status', $statuses);
                },
            ], 'total_amount')
            ->orderByDesc('rental_count')
            ->get();

        return response()->json($vehicles);
    }

    public function overdueRentals(): JsonResponse
    {
        $rentals = Rental::with(['booking.customer', 'booking.vehicle.category', 'releasedBy'])
            ->whereNull('date_in')
            ->whereHas('booking', function ($query) {
                $query->where('return_date', '<', now());
            })
            ->orderBy('date_out')
            ->get();

        return response()->json($rentals);
    }

    /**
     * Dynamically compute an executive summary report without persisting any extra summary table.
     */
    public function summary(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'period' => ['nullable', Rule::in(['this_month', 'last_month', 'this_week', 'custom', 'all_time'])],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'basis' => ['nullable', Rule::in(['completed', 'confirmed_and_completed'])],
        ]);

        $period = $validated['period'] ?? 'this_month';
        $basis = $validated['basis'] ?? 'completed';
        [$from, $to, $periodLabel] = $this->resolvePeriodRange(
            $period,
            $validated['date_from'] ?? null,
            $validated['date_to'] ?? null
        );

        $includedStatuses = $basis === 'confirmed_and_completed'
            ? ['confirmed', 'completed']
            : ['completed'];

        $basisLabel = $basis === 'confirmed_and_completed'
            ? 'Confirmed & Completed Bookings'
            : 'Completed Rentals Only (Settled Basis)';

        $bookingQuery = Booking::query();
        $this->applyDateRange($bookingQuery, 'created_at', $from, $to);
        $allPeriodBookings = $bookingQuery->get();

        $paymentQuery = Payment::with(['booking.customer', 'booking.vehicle'])
            ->whereHas('booking', function ($q) use ($includedStatuses) {
                $q->whereIn('status', $includedStatuses);
            });
        $this->applyDateRange($paymentQuery, 'paid_at', $from, $to);
        $payments = $paymentQuery->orderByDesc('paid_at')->get();

        $maintenanceQuery = Maintenance::query();
        $this->applyDateRange($maintenanceQuery, 'date_started', $from, $to);
        $maintenances = $maintenanceQuery->get();

        $releasedQuery = Rental::query();
        $this->applyDateRange($releasedQuery, 'date_out', $from, $to);

        $returnedQuery = Rental::query()->whereNotNull('date_in');
        $this->applyDateRange($returnedQuery, 'date_in', $from, $to);

        $overdueCount = Rental::whereNull('date_in')
            ->whereHas('booking', fn ($q) => $q->where('return_date', '<', now()))
            ->count();

        $depositTotal = (float) $payments->where('type', 'deposit')->sum('amount');
        $rentalTotal = (float) $payments->where('type', 'rental')->sum('amount');
        $penaltyTotal = (float) $payments->where('type', 'penalty')->sum('amount');
        $refundTotal = (float) $payments->where('type', 'refund')->sum('amount');
        $grossCollected = round($depositTotal + $rentalTotal + $penaltyTotal, 2);
        $netCashCollected = round((float) $payments->sum('amount'), 2);
        $maintenanceCost = round((float) $maintenances->sum('cost'), 2);
        $netOperatingIncome = round($netCashCollected - $maintenanceCost, 2);

        $topVehicles = Vehicle::with('category')
            ->withCount([
                'bookings as rental_count' => function ($q) use ($includedStatuses, $from, $to) {
                    $q->whereIn('status', $includedStatuses);
                    $this->applyDateRange($q, 'created_at', $from, $to);
                },
            ])
            ->withSum([
                'bookings as total_revenue' => function ($q) use ($includedStatuses, $from, $to) {
                    $q->whereIn('status', $includedStatuses);
                    $this->applyDateRange($q, 'created_at', $from, $to);
                },
            ], 'total_amount')
            ->orderByDesc('rental_count')
            ->get()
            ->map(fn ($v) => [
                'id' => $v->id,
                'vehicle' => "{$v->brand} {$v->model} ({$v->year})",
                'plate_number' => $v->plate_number,
                'category' => $v->category?->name ?? '—',
                'daily_rate' => (float) $v->daily_rate,
                'rental_count' => (int) ($v->rental_count ?? 0),
                'total_revenue' => round((float) ($v->total_revenue ?? 0), 2),
            ]);

        return response()->json([
            'meta' => [
                'period' => $period,
                'period_label' => $periodLabel,
                'date_from' => $from?->toDateString(),
                'date_to' => $to?->toDateString(),
                'basis' => $basis,
                'basis_label' => $basisLabel,
                'prepared_by' => $request->user()?->name ?? 'System Admin',
                'generated_at' => now()->toIso8601String(),
            ],
            'bookings_summary' => [
                'total' => $allPeriodBookings->count(),
                'basis_included' => $allPeriodBookings->whereIn('status', $includedStatuses)->count(),
                'completed' => $allPeriodBookings->where('status', 'completed')->count(),
                'confirmed' => $allPeriodBookings->where('status', 'confirmed')->count(),
                'pending' => $allPeriodBookings->where('status', 'pending')->count(),
                'cancelled' => $allPeriodBookings->where('status', 'cancelled')->count(),
            ],
            'operations_summary' => [
                'rentals_released' => $releasedQuery->count(),
                'rentals_returned' => $returnedQuery->count(),
                'overdue_active' => $overdueCount,
                'maintenance_logs' => $maintenances->count(),
            ],
            'financial_summary' => [
                'transaction_count' => $payments->count(),
                'gross_collected' => $grossCollected,
                'refunds' => round($refundTotal, 2),
                'net_cash_collected' => $netCashCollected,
                'maintenance_cost' => $maintenanceCost,
                'net_operating_income' => $netOperatingIncome,
                'by_type' => [
                    'deposit' => round($depositTotal, 2),
                    'rental' => round($rentalTotal, 2),
                    'penalty' => round($penaltyTotal, 2),
                    'refund' => round($refundTotal, 2),
                ],
                'by_method' => [
                    'cash' => round((float) $payments->where('method', 'cash')->sum('amount'), 2),
                    'gcash' => round((float) $payments->where('method', 'gcash')->sum('amount'), 2),
                    'card' => round((float) $payments->where('method', 'card')->sum('amount'), 2),
                ],
            ],
            'transactions' => $payments,
            'top_vehicles' => $topVehicles,
        ]);
    }

    private function resolvePeriodRange(string $period, ?string $dateFrom, ?string $dateTo): array
    {
        return match ($period) {
            'last_month' => [
                now()->subMonthNoOverflow()->startOfMonth(),
                now()->subMonthNoOverflow()->endOfMonth(),
                now()->subMonthNoOverflow()->format('F Y'),
            ],
            'this_week' => [
                now()->startOfWeek(),
                now()->endOfWeek(),
                'This Week (' . now()->startOfWeek()->format('M d') . ' - ' . now()->endOfWeek()->format('M d, Y') . ')',
            ],
            'all_time' => [
                null,
                null,
                'All Time',
            ],
            'custom' => [
                $dateFrom ? Carbon::parse($dateFrom)->startOfDay() : null,
                $dateTo ? Carbon::parse($dateTo)->endOfDay() : null,
                ($dateFrom || $dateTo)
                    ? trim(($dateFrom ?? 'Start') . ' to ' . ($dateTo ?? 'Present'))
                    : 'Custom Range',
            ],
            default => [
                now()->startOfMonth(),
                now()->endOfMonth(),
                now()->format('F Y'),
            ],
        };
    }

    private function applyDateRange($query, string $column, ?Carbon $from, ?Carbon $to): void
    {
        if ($from) {
            $query->where($column, '>=', $from);
        }

        if ($to) {
            $query->where($column, '<=', $to);
        }
    }
}
