<?php

namespace App\Http\Controllers;

use App\Models\Fault;
use App\Models\Machine;
use App\Models\RestockTask;
use Illuminate\View\View;

/** Operator home (mobile-first): today's tasks, assigned machines and open faults. */
class OperatorDashboardController extends Controller
{
    public function __invoke(): View
    {
        $id = auth()->id();
        $tasks = RestockTask::with('machine:id,code,name,address')->withCount('items')->where('operator_id', $id)->whereIn('status', ['pending', 'in_progress']);

        return view('dashboards.operator', [
            'tasks' => $tasks->orderByRaw("field(status, 'in_progress', 'pending')")->orderBy('scheduled_for')->get(),
            // Worst first, with units in stock, so the operator can see which machines need a visit and tap straight into one.
            'machines' => Machine::where('assigned_operator_id', $id)
                ->withSum('slots as stock_qty', 'current_qty')->withSum('slots as stock_capacity', 'capacity')
                ->with(['restockTasks' => fn ($q) => $q->where('operator_id', $id)->whereIn('status', ['pending', 'in_progress'])->latest('id')])
                ->orderByRaw("field(operational_status, 'out_of_stock', 'needs_restocking', 'offline', 'normal')")->orderBy('code')->get(),
            'faults' => Fault::with('machine:id,code,name')->where('assigned_to', $id)->whereNotIn('status', ['resolved', 'closed'])->latest()->get(),
        ]);
    }
}
