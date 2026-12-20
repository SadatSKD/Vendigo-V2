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
    Route::post('/machines', [AdminMachineController::class, 'store'])->name('machines.store');
    Route::post('/machines/offline-check', [AdminMachineController::class, 'offlineCheck'])->name('machines.offline-check');
    Route::get('/machines/{machine}', [AdminMachineController::class, 'show'])->name('machines.show');
    Route::get('/machines/{machine}/edit', [AdminMachineController::class, 'edit'])->name('machines.edit');
    Route::put('/machines/{machine}', [AdminMachineController::class, 'update'])->name('machines.update');
    Route::post('/machines/{machine}/retire', [AdminMachineController::class, 'retire'])->name('machines.retire');
    Route::post('/machines/{machine}/restore', [AdminMachineController::class, 'restore'])->name('machines.restore');
    Route::post('/machines/{machine}/allocate', [AdminMachineController::class, 'allocate'])->name('machines.allocate');
    Route::post('/machines/{machine}/release', [AdminMachineController::class, 'release'])->name('machines.release');
    Route::post('/machines/{machine}/token', [AdminMachineController::class, 'regenerateToken'])->name('machines.token');
});

Areas::company(function () {
    Route::get('/machines', [CompanyMachineController::class, 'index'])->name('machines.index');
});
