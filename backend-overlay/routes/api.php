<?php

use App\Http\Controllers\Api\{
    AddonIncomeController, 
    AuthController, 
    DashboardController, 
    ExpenseController, 
    FixExpenseController, 
    RateController, 
    ReservationController, 
    TenantController,
    CalendarController,
    AvailabilityController
    };
use App\Http\Middleware\ResolveTenant;
use Illuminate\Support\Facades\Route;

// Landlord-level (no tenant selected yet): the "Select Business" screen.
Route::get('/tenants', [TenantController::class, 'index']);
Route::get('/tenants/{slug}', [TenantController::class, 'show']);

// Tenant-level: every request must carry X-Tenant: <slug>.
Route::middleware(ResolveTenant::class)->group(function () {
    // Public (guests)
    Route::get('/rates', [RateController::class, 'index']);
    Route::post('/reservations', [ReservationController::class, 'store'])->middleware('throttle:10,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/availability', [AvailabilityController::class, 'index'])->middleware('throttle:60,1');


    // Admin only
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/dashboard', [DashboardController::class, 'summary']);

        Route::apiResource('reservations', ReservationController::class)->except('store');
        Route::post('/reservations/{reservation}/addons', [AddonIncomeController::class, 'store']);
        Route::delete('/reservations/{reservation}/addons/{addon}', [AddonIncomeController::class, 'destroy']);
        Route::post('/reservations/{reservation}/approve', [ReservationController::class, 'approve']);

        Route::apiResource('rates', RateController::class)->except('index');
        Route::apiResource('expenses', ExpenseController::class);
        Route::apiResource('fix-expenses', FixExpenseController::class);
        Route::get('/calendar', [CalendarController::class, 'index']);
        
    });
});
