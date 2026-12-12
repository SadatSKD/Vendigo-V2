<?php

namespace App\Modules\Status\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/** M2-2 Machine status, low-stock and offline detection · owner: Member 2 · Mehbub. Stub from the skeleton: replace the bodies, keep authorize() calls. */
class AdminStatusController extends Controller
{
    public function index(): View
    {
        return view('modules.status.admin-status-index');
    }
}
