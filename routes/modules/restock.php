<?php

// M3-2 Restock tasks and operator mobile page · owner: Member 3 · Sadat
// Add this feature's routes here. Names follow {area}.{feature}.{action}. Do not edit routes/web.php.

use App\Modules\Restock\Http\Controllers\CompanyRestockController;
use App\Modules\Restock\Http\Controllers\OperatorTaskController;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

Areas::company(function () {
    Route::get('/restock', [CompanyRestockController::class, 'index'])->name('restock.index');
});

Areas::operator(function () {
    Route::get('/tasks', [OperatorTaskController::class, 'index'])->name('tasks.index');
    Route::get('/tasks/{task}', [OperatorTaskController::class, 'show'])->name('tasks.show');
});
