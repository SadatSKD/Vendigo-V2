<?php

// M1-1 Machine inventory, location and allocation · owner: Member 1 · Eeshan
// Add this feature's routes here. Names follow {area}.{feature}.{action}. Do not edit routes/web.php.

use App\Modules\Machines\Http\Controllers\AdminMachineController;
use App\Modules\Machines\Http\Controllers\CompanyMachineController;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

Areas::admin(function () {
    Route::get('/machines', [AdminMachineController::class, 'index'])->name('machines.index');
    Route::get('/machines/create', [AdminMachineController::class, 'create'])->name('machines.create');
});

Areas::company(function () {
    Route::get('/machines', [CompanyMachineController::class, 'index'])->name('machines.index');
});
