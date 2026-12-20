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
            'machines' => Machine::where('assigned_operator_id', $id)->orderBy('code')->get(),
            'faults' => Fault::with('machine:id,code,name')->where('assigned_to', $id)->whereNotIn('status', ['resolved', 'closed'])->latest()->get(),
        ]);
    }
}
