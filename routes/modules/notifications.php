<?php

// M2-3 Notifications · owner: Member 2 · Mehbub
// Add this feature's routes here. Names follow {area}.{feature}.{action}. Do not edit routes/web.php.

use App\Modules\Notifications\Http\Controllers\NotificationController;
use App\Support\Areas;
use Illuminate\Support\Facades\Route;

Areas::auth(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/{id}/unread', [NotificationController::class, 'unread'])->name('notifications.unread');
});
