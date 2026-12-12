<?php

// M4-2 Replenishment history · owner: Member 4 · Sadman
// Add this feature's routes here. Names follow {area}.{feature}.{action}. Do not edit routes/web.php.

use App\Modules\Replenishments\Http\Controllers\CompanyReplenishmentController;
use App\Modules\Replenishments\Http\Controllers\OperatorHistoryController;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

Areas::company(function () {
    Route::get('/replenishments', [CompanyReplenishmentController::class, 'index'])->name('replenishments.index');
});

Areas::operator(function () {
    Route::get('/history', [OperatorHistoryController::class, 'index'])->name('history.index');
});
