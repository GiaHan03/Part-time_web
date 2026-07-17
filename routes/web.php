<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\TimekeepingController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\SalaryAdvanceController;
use App\Http\Controllers\AuthController;

// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showAuthForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register'])->name('register');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        return view('dashboard');
    });

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::prefix('api')->group(function () {
        Route::get('/dashboard/stats', [DashboardController::class, 'stats'])->middleware('can:view_dashboard');
        
        Route::get('/employees', [EmployeeController::class, 'index']);
        Route::post('/employees', [EmployeeController::class, 'store'])->middleware('can:manage_employees');
        Route::put('/employees/{id}', [EmployeeController::class, 'update'])->middleware('can:manage_employees');
        Route::delete('/employees/{id}', [EmployeeController::class, 'destroy'])->middleware('can:manage_employees');
        
        Route::get('/shifts', [ShiftController::class, 'index'])->middleware('can:view_shifts');
        Route::get('/shifts/timetable-stats', [ShiftController::class, 'timetableStats']);
        Route::get('/shifts/registrations', [ShiftController::class, 'registrations'])->middleware('can:manage_shifts');
        Route::post('/shifts/register', [ShiftController::class, 'register']);
        Route::post('/shift-registrations/{id}/approve', [ShiftController::class, 'approveRegistration'])->middleware('can:manage_shifts');
        Route::post('/shift-registrations/{id}/reject', [ShiftController::class, 'rejectRegistration'])->middleware('can:manage_shifts');
        Route::put('/shift-registrations/{id}', [ShiftController::class, 'updateRegistration'])->middleware('can:manage_shifts');
        Route::put('/shifts/{id}/drag-drop', [ShiftController::class, 'dragDropUpdate'])->middleware('can:manage_shifts');
        Route::post('/shifts', [ShiftController::class, 'store'])->middleware('can:manage_shifts');
        Route::put('/shifts/{id}', [ShiftController::class, 'update'])->middleware('can:manage_shifts');
        
        Route::get('/timekeeping/history', [TimekeepingController::class, 'history'])->middleware('can:view_timekeeping');
        Route::post('/timekeeping/checkin', [TimekeepingController::class, 'checkin'])->middleware('can:view_timekeeping');
        Route::post('/timekeeping/checkout', [TimekeepingController::class, 'checkout'])->middleware('can:view_timekeeping');
        Route::get('/timekeeping/manager-summary', [TimekeepingController::class, 'managerSummary'])->middleware('can:view_timekeeping');
        Route::get('/timekeeping/status', [TimekeepingController::class, 'status'])->middleware('can:view_timekeeping');
        
        Route::get('/payroll', [PayrollController::class, 'index'])->middleware('can:view_payroll');
        Route::post('/payroll/adjustment', [PayrollController::class, 'updateAdjustment'])->middleware('can:view_payroll');
        Route::post('/payroll/pay', [PayrollController::class, 'pay'])->middleware('can:view_payroll');
        
        Route::get('/salary-advances', [SalaryAdvanceController::class, 'index'])->middleware('can:view_payroll');
        Route::post('/salary-advances', [SalaryAdvanceController::class, 'store'])->middleware('can:view_payroll');
        Route::put('/salary-advances/{id}/status', [SalaryAdvanceController::class, 'updateStatus'])->middleware('can:view_payroll');

        Route::get('/settings', [\App\Http\Controllers\SettingController::class, 'index'])->middleware('can:manage_settings');
        Route::put('/settings', [\App\Http\Controllers\SettingController::class, 'update'])->middleware('can:manage_settings');
    });
});
