<?php

// M1-3 Fault reporting (incl. QR) and escalation · owner: Member 1 · Eeshan
// Add this feature's routes here. Names follow {area}.{feature}.{action}. Do not edit routes/web.php.

use App\Modules\Faults\Http\Controllers\AccountFaultController;
use App\Modules\Faults\Http\Controllers\AdminFaultController;
use App\Modules\Faults\Http\Controllers\CompanyFaultController;
use App\Modules\Faults\Http\Controllers\OperatorFaultController;
use App\Modules\Faults\Http\Controllers\ReportFaultController;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

Areas::admin(function () {
    Route::get('/faults', [AdminFaultController::class, 'index'])->name('faults.index');
});

Areas::company(function () {
    Route::get('/faults', [CompanyFaultController::class, 'index'])->name('faults.index');
});

Areas::operator(function () {
    Route::get('/faults', [OperatorFaultController::class, 'index'])->name('faults.index');
});

Areas::account(function () {
    Route::get('/faults', [AccountFaultController::class, 'index'])->name('faults.index');
});

// Public routes (no login)
Route::get('/report/{code}', [ReportFaultController::class, 'create'])->name('faults.report');
