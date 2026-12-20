<?php

// M3-4 Sales analytics · owner: Member 3 · Sadat
// Add this feature's routes here. Names follow {area}.{feature}.{action}. Do not edit routes/web.php.

use App\Modules\Analytics\Http\Controllers\AdminAnalyticsController;
use App\Modules\Analytics\Http\Controllers\CompanyAnalyticsController;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

Areas::admin(function () {
    Route::get('/analytics', [AdminAnalyticsController::class, 'index'])->name('analytics.index');
});

Areas::company(function () {
    Route::get('/analytics', [CompanyAnalyticsController::class, 'index'])->name('analytics.index');
});
