<?php

// M1-3 Fault reporting (incl. QR) and escalation · owner: Member 1 · Eeshan
// Add this feature's routes here. Names follow {area}.{feature}.{action}. Do not edit routes/web.php.

use App\Modules\Faults\Http\Controllers\AccountFaultController;
use App\Modules\Faults\Http\Controllers\AdminFaultController;
use App\Modules\Faults\Http\Controllers\CompanyFaultController;
use App\Modules\Faults\Http\Controllers\FaultController;
use App\Modules\Faults\Http\Controllers\FaultQrController;
use App\Modules\Faults\Http\Controllers\OperatorFaultController;
use App\Modules\Faults\Http\Controllers\ReportFaultController;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

Areas::admin(function () {
    Route::get('/faults', [AdminFaultController::class, 'index'])->name('faults.index');
    Route::get('/faults/qr', FaultQrController::class)->name('faults.qr');
});

Areas::company(function () {
    Route::get('/faults', [CompanyFaultController::class, 'index'])->name('faults.index');
    Route::get('/faults/qr', FaultQrController::class)->name('faults.qr');
});

Areas::operator(function () {
    Route::get('/faults', [OperatorFaultController::class, 'index'])->name('faults.index');
});

Areas::account(function () {
    Route::get('/faults', [AccountFaultController::class, 'index'])->name('faults.index');
});

// Any signed-in role: report from the app, open a fault, move it through the workflow (FaultWorkflow decides who may).
Areas::auth(function () {
    Route::get('/faults/new', [FaultController::class, 'create'])->name('faults.create');
    Route::post('/faults', [FaultController::class, 'store'])->name('faults.store');
    Route::get('/faults/{fault}', [FaultController::class, 'show'])->whereNumber('fault')->name('faults.show');
    Route::post('/faults/{fault}/assign', [FaultController::class, 'assign'])->name('faults.assign');
    Route::post('/faults/{fault}/escalate', [FaultController::class, 'escalate'])->name('faults.escalate');
    Route::post('/faults/{fault}/resolve', [FaultController::class, 'resolve'])->name('faults.resolve');
    Route::post('/faults/{fault}/close', [FaultController::class, 'close'])->name('faults.close');
});

// Public routes (no login). The QR code lands here. Guests are rate-limited (BR-11).
Route::get('/report/{code}', [ReportFaultController::class, 'create'])->name('faults.report');
Route::post('/report/{code}', [ReportFaultController::class, 'store'])->middleware('throttle:5,10')->name('faults.report.store');
Route::get('/report/{code}/thanks', [ReportFaultController::class, 'done'])->name('faults.report.done');
