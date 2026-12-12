<?php

// M2-4 Authority renewal and suspension · owner: Member 2 · Mehbub
// Add this feature's routes here. Names follow {area}.{feature}.{action}. Do not edit routes/web.php.

use App\Modules\Authority\Http\Controllers\AdminAllocationController;
use App\Modules\Authority\Http\Controllers\CompanyRenewalController;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

Areas::admin(function () {
    Route::get('/allocations', [AdminAllocationController::class, 'index'])->name('allocations.index');
});

Areas::company(function () {
    Route::get('/renewals', [CompanyRenewalController::class, 'index'])->name('renewals.index');
});
