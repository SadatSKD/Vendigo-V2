<?php

namespace App\Modules\Faults\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Fault;
use Illuminate\Contracts\View\View;

/**
 * M1-3 Faults (operator) · owner: Member 1 · Eeshan. Only faults assigned to this operator.
 * Hardware faults go to Vendigo and are never assigned, so they never show up here.
 */
class OperatorFaultController extends Controller
{
    public function index(): View
    {
        return view('modules.faults.operator-faults-index', [
            'faults' => Fault::with('machine:id,code,name')->where('assigned_to', auth()->id())
                ->orderByRaw("case status when 'assigned' then 0 when 'reported' then 1 when 'escalated' then 2 when 'resolved' then 3 else 4 end")
                ->latest()->get(),
        ]);
    }
}
