<?php

// M4-3 Activity audit log · owner: Member 4 · Sadman
// Add this feature's routes here. Names follow {area}.{feature}.{action}. Do not edit routes/web.php.

use App\Modules\Audit\Http\Controllers\AdminAuditController;
use App\Modules\Audit\Http\Controllers\CompanyAuditController;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

Areas::admin(function () {
    Route::get('/audit', [AdminAuditController::class, 'index'])->name('audit.index');
});

Areas::company(function () {
    Route::get('/audit', [CompanyAuditController::class, 'index'])->name('audit.index');
});
