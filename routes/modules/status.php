<?php

// M2-2 Machine status, low-stock and offline detection · owner: Member 2 · Mehbub
// Add this feature's routes here. Names follow {area}.{feature}.{action}. Do not edit routes/web.php.

use App\Modules\Status\Http\Controllers\AdminStatusController;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

Areas::admin(function () {
    Route::get('/status', [AdminStatusController::class, 'index'])->name('status.index');
});

// The same dashboard for a company: the tenant scope limits it to that company's own machines.
Areas::company(function () {
    Route::get('/status', [AdminStatusController::class, 'index'])->name('status.index');
});
