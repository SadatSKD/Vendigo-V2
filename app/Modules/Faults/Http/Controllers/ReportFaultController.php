<?php

namespace App\Modules\Faults\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/** M1-3 Fault reporting (incl. QR) and escalation · owner: Member 1 · Eeshan. Stub from the skeleton: replace the bodies, keep authorize() calls. */
class ReportFaultController extends Controller
{
    public function create(string $code): View
    {
        return view('modules.faults.faults-report');
    }
}
