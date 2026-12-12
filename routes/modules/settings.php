<?php

// M4-4 Settings and data export · owner: Member 4 · Sadman
// Add this feature's routes here. Names follow {area}.{feature}.{action}. Do not edit routes/web.php.

use App\Modules\Settings\Http\Controllers\AdminExportController;
use App\Modules\Settings\Http\Controllers\AdminSettingsController;
use App\Modules\Settings\Http\Controllers\CompanyExportController;
use App\Modules\Settings\Http\Controllers\CompanySettingsController;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

Areas::admin(function () {
    Route::get('/settings', [AdminSettingsController::class, 'edit'])->name('settings.edit');
    Route::get('/exports', [AdminExportController::class, 'index'])->name('exports.index');
});

Areas::company(function () {
    Route::get('/settings', [CompanySettingsController::class, 'edit'])->name('settings.edit');
    Route::get('/exports', [CompanyExportController::class, 'index'])->name('exports.index');
});
