<?php

namespace App\Modules\Applications\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/** M2-1 Machine application, approval and online payment · owner: Member 2 · Mehbub. Stub from the skeleton: replace the bodies, keep authorize() calls. */
class AccountApplicationController extends Controller
{
    public function index(): View
    {
        return view('modules.applications.account-applications-index');
    }

    public function create(): View
    {
        return view('modules.applications.account-applications-create');
    }
}
