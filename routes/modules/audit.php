<?php

use App\Modules\Audit\Http\Controllers\AdminAuditController;
use App\Modules\Audit\Http\Controllers\CompanyAuditController;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

Areas::admin(fn () => Route::get('/audit', [AdminAuditController::class, 'index'])->name('audit.index'));
Areas::company(fn () => Route::get('/audit', [CompanyAuditController::class, 'index'])->name('audit.index'));
