<?php

// M3-3 Sales data entry (manual and CSV) · owner: Member 3 · Sadat
// Add this feature's routes here. Names follow {area}.{feature}.{action}. Do not edit routes/web.php.

use App\Modules\Sales\Http\Controllers\AdminSalesController;
use App\Modules\Sales\Http\Controllers\CompanySalesController;
use App\Modules\Sales\Http\Controllers\CompanySalesImportController;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

Areas::admin(function () {
    Route::get('/sales', [AdminSalesController::class, 'index'])->name('sales.index');
});

Areas::company(function () {
    Route::get('/sales', [CompanySalesController::class, 'index'])->name('sales.index');
    Route::get('/sales/import', [CompanySalesImportController::class, 'create'])->name('sales.import');
});
