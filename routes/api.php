<?php

use App\Http\Controllers\Api\PublicMachineController;
use Illuminate\Support\Facades\Route;

/*
| Public, read-only data (no login). Public columns only: never tokens, never company ids.
| The machine API v1 (token protected: purchase, report) is added in skeleton step S8.
*/
Route::get('/public/machines', [PublicMachineController::class, 'index'])->middleware('throttle:120,1')->name('api.public.machines');
