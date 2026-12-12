<?php

namespace App\Modules\Notifications\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/** M2-3 Notifications · owner: Member 2 · Mehbub. Stub from the skeleton: replace the bodies, keep authorize() calls. */
class NotificationController extends Controller
{
    public function index(): View
    {
        return view('modules.notifications.notifications-index');
    }
}
