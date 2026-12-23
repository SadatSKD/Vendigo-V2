<?php

use App\Modules\Replenishments\Http\Controllers\CompanyReplenishmentController;
use App\Modules\Replenishments\Http\Controllers\OperatorHistoryController;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

Areas::company(function () {
    Route::get('/replenishments', [CompanyReplenishmentController::class, 'index'])->name('replenishments.index');
    Route::get('/replenishments.csv', [CompanyReplenishmentController::class, 'csv'])->name('replenishments.csv');
    Route::get('/replenishments/{replenishment}', [CompanyReplenishmentController::class, 'show'])->name('replenishments.show');
});
Areas::operator(function () {
    Route::get('/history', [OperatorHistoryController::class, 'index'])->name('history.index');
    Route::get('/history/{replenishment}', [OperatorHistoryController::class, 'show'])->name('history.show');
});
