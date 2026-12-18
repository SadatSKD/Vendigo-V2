<?php

// M3-3 Sales data entry (manual and CSV) · owner: Member 3 · Sadat
// Add this feature's routes here. Names follow {area}.{feature}.{action}. Do not edit routes/web.php.

use App\Modules\Sales\Http\Controllers\AdminSalesController;
use App\Modules\Sales\Http\Controllers\CompanySalesController;
use App\Modules\Sales\Http\Controllers\CompanySalesImportController;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

$entryRoutes = function () {
    Route::get('/sales/import', [CompanySalesImportController::class, 'create'])->name('sales.import');
    Route::get('/sales/import/template', [CompanySalesImportController::class, 'template'])->name('sales.template');
    Route::post('/sales/import', [CompanySalesImportController::class, 'upload'])->name('sales.upload');
    Route::post('/sales/manual', [CompanySalesImportController::class, 'store'])->name('sales.manual');
    Route::get('/sales/import/{batch}/errors', [CompanySalesImportController::class, 'errors'])->name('sales.errors');
};

Areas::admin(function () use ($entryRoutes) {
    Route::get('/sales', [AdminSalesController::class, 'index'])->name('sales.index');
    $entryRoutes();
});

Areas::company(function () use ($entryRoutes) {
    Route::get('/sales', [CompanySalesController::class, 'index'])->name('sales.index');
    $entryRoutes();
});
