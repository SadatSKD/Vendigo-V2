<?php

// M2-3 Notifications · owner: Member 2 · Mehbub
// Add this feature's routes here. Names follow {area}.{feature}.{action}. Do not edit routes/web.php.

use App\Modules\Notifications\Http\Controllers\NotificationController;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

Areas::auth(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
});
