<?php

// M1-2 Stock entry (API and manual) · owner: Member 1 · Eeshan
// Add this feature's routes here. Names follow {area}.{feature}.{action}. Do not edit routes/web.php.

use App\Modules\Stock\Http\Controllers\CompanyStockController;
use App\Modules\Stock\Http\Controllers\OperatorStockController;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

Areas::company(function () {
    Route::get('/machines/{machine}/stock', [CompanyStockController::class, 'index'])->name('stock.index');
});

Areas::operator(function () {
    Route::get('/stock', [OperatorStockController::class, 'index'])->name('stock.index');
});
