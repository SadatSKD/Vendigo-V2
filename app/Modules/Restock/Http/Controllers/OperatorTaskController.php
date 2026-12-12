<?php

namespace App\Modules\Restock\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\RestockTask;
use Illuminate\Contracts\View\View;

/** M3-2 Restock tasks and operator mobile page · owner: Member 3 · Sadat. Lists built; start, collect and complete actions are still to build. */
class OperatorTaskController extends Controller
{
    public function index(): View
    {
        return view('modules.restock.operator-tasks-index', [
            'tasks' => RestockTask::with('machine:id,code,name')->withCount('items')->where('operator_id', auth()->id())
                ->orderByRaw("field(status, 'in_progress', 'pending', 'completed', 'cancelled')")->latest('scheduled_for')->get(),
        ]);
    }

    public function show(RestockTask $task): View
    {
        $this->authorize('view', $task); // operators only see tasks assigned to them

        return view('modules.restock.operator-tasks-show', ['task' => $task->load(['machine', 'items.slot', 'items.product'])]);
    }
}
