<?php

namespace App\Modules\Authority\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/** M2-4 Authority renewal and suspension · owner: Member 2 · Mehbub. Stub from the skeleton: replace the bodies, keep authorize() calls. */
class AdminAllocationController extends Controller
{
    public function index(): View
    {
        return view('modules.authority.admin-allocations-index');
    }
}
