<?php

namespace App\Modules\Machines\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/** M1-1 Machine inventory, location and allocation · owner: Member 1 · Eeshan. Stub from the skeleton: replace the bodies, keep authorize() calls. */
class CompanyMachineController extends Controller
{
    public function index(): View
    {
        return view('modules.machines.company-machines-index');
    }
}
