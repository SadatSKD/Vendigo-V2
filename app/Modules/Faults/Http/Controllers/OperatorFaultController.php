<?php

namespace App\Modules\Faults\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Fault;
use Illuminate\Contracts\View\View;

/** M1-3 Fault reporting (incl. QR) and escalation · owner: Member 1 · Eeshan. List built; resolve and escalate are still to build. */
class OperatorFaultController extends Controller
{
    public function index(): View
    {
        return view('modules.faults.operator-faults-index', [
            'faults' => Fault::with('machine:id,code,name')->where('assigned_to', auth()->id())
                ->orderByRaw("field(status, 'escalated', 'assigned', 'reported', 'resolved', 'closed')")->latest()->get(),
        ]);
    }
}
