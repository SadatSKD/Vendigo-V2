<?php

// Member 2: stock entry, original assignment. Shared StockService contract unchanged.
use App\Modules\Stock\Http\Controllers\StockManagementController;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

Areas::admin(function () {
    Route::get('/stock', [StockManagementController::class, 'index'])->name('stock.index');
    Route::get('/machines/{machine}/stock', [StockManagementController::class, 'show'])->name('stock.show');
    Route::post('/machines/{machine}/stock', [StockManagementController::class, 'update'])->name('stock.update');
    Route::post('/machines/{machine}/stock/refill-all', [StockManagementController::class, 'refillAll'])->name('stock.refill');
});
Areas::company(function () {
    // Preserve the existing company.stock.index link contract (machine argument).
    Route::get('/stock', [StockManagementController::class, 'index'])->name('stock.list');
    Route::get('/machines/{machine}/stock', [StockManagementController::class, 'show'])->name('stock.index');
    Route::get('/machines/{machine}/stock/details', [StockManagementController::class, 'show'])->name('stock.show');
    // No stock writes here on purpose: a company reads stock and sends a restock notice; its assigned operator does the counting and filling.
});
Areas::operator(function () {
    Route::get('/stock', [StockManagementController::class, 'index'])->name('stock.index');
    Route::get('/machines/{machine}/stock', [StockManagementController::class, 'show'])->name('stock.show');
    Route::post('/machines/{machine}/stock', [StockManagementController::class, 'update'])->name('stock.update');
    Route::post('/machines/{machine}/stock/refill-all', [StockManagementController::class, 'refillAll'])->name('stock.refill');
});
