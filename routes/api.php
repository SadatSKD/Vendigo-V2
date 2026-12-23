<?php

use App\Http\Controllers\Api\PublicMachineController;
use App\Http\Controllers\Api\V1\MachineApiController;
use App\Http\Controllers\Api\V1\MachineStockReportController;
use Illuminate\Support\Facades\Route;

/*
| Public, read-only data (no login). Public columns only: never tokens, never company ids.
*/
Route::get('/public/machines', [PublicMachineController::class, 'index'])->middleware('throttle:120,1')->name('api.public.machines');

/*
| Machine API v1 (SKELETON section 14). Token or simulator key; 60 requests a minute per machine.
*/
Route::prefix('v1/machines/{code}')->middleware(['machine.auth', 'throttle:machine-api'])->name('api.v1.')->group(function () {
    Route::get('/', [MachineApiController::class, 'show'])->name('show');
    Route::post('/purchase', [MachineApiController::class, 'purchase'])->name('purchase');
    Route::post('/heartbeat', [MachineApiController::class, 'heartbeat'])->name('heartbeat');
    Route::post('/stock', MachineStockReportController::class)->middleware('machine.auth:token')->name('stock');
});
