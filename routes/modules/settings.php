<?php

use App\Modules\Settings\Http\Controllers\AdminExportController;
use App\Modules\Settings\Http\Controllers\AdminSettingsController;
use App\Modules\Settings\Http\Controllers\CompanyExportController;
use App\Modules\Settings\Http\Controllers\CompanySettingsController;
use App\Modules\Settings\Http\Controllers\ExportController;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

Areas::admin(function () {
    Route::get('/settings', [AdminSettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');
    Route::get('/exports', [AdminExportController::class, 'index'])->name('exports.index');
    Route::post('/exports', [ExportController::class, 'create'])->name('exports.create');
    Route::get('/exports/{export}/download', [ExportController::class, 'download'])->name('exports.download');
});
Areas::company(function () {
    Route::get('/settings', [CompanySettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [CompanySettingsController::class, 'update'])->name('settings.update');
    Route::get('/exports', [CompanyExportController::class, 'index'])->name('exports.index');
    Route::post('/exports', [ExportController::class, 'create'])->name('exports.create');
    Route::get('/exports/{export}/download', [ExportController::class, 'download'])->name('exports.download');
});
