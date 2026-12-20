<?php

// M3-1 Public machine finder · owner: Member 3 · Sadat
// Add this feature's routes here. Names follow {area}.{feature}.{action}. Do not edit routes/web.php.

use App\Modules\Finder\Http\Controllers\FinderController;
use Illuminate\Support\Facades\Route;

// Public routes (no login)
Route::get('/machines', [FinderController::class, 'index'])->name('finder.index');
Route::get('/machines/{code}', [FinderController::class, 'show'])->name('finder.show');
