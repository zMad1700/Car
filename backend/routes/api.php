<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\MaintenanceController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\RefundController;
use App\Http\Controllers\Api\RentalController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SecurityLogController;
use App\Http\Controllers\Api\VehicleCategoryController;
use App\Http\Controllers\Api\VehicleController;
use Illuminate\Support\Facades\Route;

// Public routes (no authentication required)
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::get('/categories', [VehicleCategoryController::class, 'index']);
Route::get('/vehicles', [VehicleController::class, 'index']);
Route::get('/vehicles/{vehicle}', [VehicleController::class, 'show']);
Route::get('/vehicles/{vehicle}/availability', [VehicleController::class, 'availability'])->middleware('throttle:public-lookup');

Route::post('/bookings', [BookingController::class, 'store'])->middleware('throttle:booking-submit');
Route::post('/bookings/track', [BookingController::class, 'track'])->middleware('throttle:public-lookup');
Route::post('/bookings/cancel', [BookingController::class, 'customerCancel'])->middleware('throttle:public-lookup');
Route::post('/bookings/extend', [BookingController::class, 'customerExtend'])->middleware('throttle:public-lookup');
Route::get('/bookings/{referenceCode}/receipt', [BookingController::class, 'receipt'])->middleware('throttle:public-lookup');

// Staff Portal routes (accessible to both Admin and Employee)
Route::middleware(['auth:sanctum', 'staff_portal'])->prefix('admin')->group(function () {
    // Always accessible even when must_change_password is true
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/change-password', [AuthController::class, 'changePassword'])->middleware('throttle:password-change');

    // All operational & admin endpoints require the user to have changed any default password first
    Route::middleware('password_changed')->group(function () {
        // Operational dashboard (sensitive financial data omitted for employees)
        Route::get('/dashboard', [DashboardController::class, 'index']);

        // Read-only fleet & categories view for daily operations
        Route::get('/categories', [VehicleCategoryController::class, 'index']);
        Route::get('/categories/{category}', [VehicleCategoryController::class, 'show']);
        Route::get('/vehicles', [VehicleController::class, 'index']);
        Route::get('/vehicles/{vehicle}', [VehicleController::class, 'show']);

        // Process customer reservations
        Route::get('/bookings', [BookingController::class, 'index']);
        Route::get('/bookings/{booking}', [BookingController::class, 'show']);
        Route::post('/bookings/{booking}/confirm', [BookingController::class, 'confirm']);
        Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel']);

        // Record vehicle pickup/return, update rental status, upload inspection photos
        Route::get('/rentals', [RentalController::class, 'index']);
        Route::post('/rentals/release', [RentalController::class, 'release']);
        Route::post('/rentals/{rental}/return', [RentalController::class, 'returnVehicle']);
        Route::patch('/rentals/{rental}/status', [RentalController::class, 'updateStatus']);
        Route::post('/rentals/{rental}/inspection-photos', [RentalController::class, 'uploadInspectionPhotos']);

        // Record payment transactions (no delete endpoint — transaction history cannot be deleted)
        Route::get('/payments', [PaymentController::class, 'index']);
        Route::post('/payments', [PaymentController::class, 'store']);

        // Report vehicle damage or maintenance issues (deletion restricted to admin)
        Route::get('/maintenance', [MaintenanceController::class, 'index']);
        Route::post('/maintenance', [MaintenanceController::class, 'store']);
        Route::put('/maintenance/{maintenance}', [MaintenanceController::class, 'update']);
        Route::patch('/maintenance/{maintenance}', [MaintenanceController::class, 'update']);

        // Admin-only routes (Employees receive 403 Forbidden)
        Route::middleware('admin')->group(function () {
            // System settings & categories management
            Route::post('/categories', [VehicleCategoryController::class, 'store']);
            Route::put('/categories/{category}', [VehicleCategoryController::class, 'update']);
            Route::patch('/categories/{category}', [VehicleCategoryController::class, 'update']);
            Route::delete('/categories/{category}', [VehicleCategoryController::class, 'destroy']);

            // Vehicle creation, editing, and deletion
            Route::post('/vehicles', [VehicleController::class, 'store']);
            Route::put('/vehicles/{vehicle}', [VehicleController::class, 'update']);
            Route::patch('/vehicles/{vehicle}', [VehicleController::class, 'update']);
            Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy']);

            // Delete maintenance records
            Route::delete('/maintenance/{maintenance}', [MaintenanceController::class, 'destroy']);

            // Manage staff accounts (Admins & Employees)
            Route::apiResource('employees', EmployeeController::class)->except(['show']);

            // Sensitive financial & analytical reports
            Route::get('/reports/income', [ReportController::class, 'income']);
            Route::get('/reports/most-rented', [ReportController::class, 'mostRentedVehicles']);
            Route::get('/reports/overdue', [ReportController::class, 'overdueRentals']);
            Route::get('/reports/summary', [ReportController::class, 'summary']);

            // Admin approval for rental returns (triggers Gmail thank-you notice)
            Route::post('/rentals/{rental}/approve-return', [RentalController::class, 'approveReturn']);

            // Refund Management (review, approve, reject deposit refunds)
            Route::get('/refunds', [RefundController::class, 'index']);
            Route::post('/refunds/{refund}/approve', [RefundController::class, 'approve']);
            Route::post('/refunds/{refund}/reject', [RefundController::class, 'reject']);

            // Security audit logs
            Route::get('/security-logs', [SecurityLogController::class, 'index']);
        });
    });
});
