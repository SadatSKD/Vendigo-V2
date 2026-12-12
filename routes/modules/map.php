<?php

use App\Http\Controllers\MapMachineController;
use Illuminate\Support\Facades\Route;

// Private pin details for the shared map (stock + sales). Authorisation is inside the controller.
Route::middleware('auth')->get('/map/machines/{code}', [MapMachineController::class, 'show'])->name('map.machine');
