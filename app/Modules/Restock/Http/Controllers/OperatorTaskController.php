<?php

namespace App\Modules\Restock\Http\Controllers;

use App\Enums\TaskStatus;
use App\Events\TaskUpdated;
use App\Http\Controllers\Controller;
use App\Models\RestockTask;
use App\Models\RestockTaskItem;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * M3-2 operator mobile page · owner: Member 3 · Sadat.
 * Phone flow: open task → tick items as collected (the first tick moves the task to in progress) → enter what was
 * actually loaded → complete (TaskManagementController::complete → ReplenishmentRecorder).
 */
class OperatorTaskController extends Controller
{
    public function index(): View
    {
        $tasks = RestockTask::with('machine:id,code,name,address')->withCount('items')->where('operator_id', auth()->id())
            ->orderByRaw("field(status, 'in_progress', 'pending', 'completed', 'cancelled')")->latest('scheduled_for')->get();

        return view('modules.restock.operator-tasks-index', [
            'open' => $tasks->filter(fn ($t) => in_array($t->status, [TaskStatus::Pending, TaskStatus::InProgress], true)),
            'done' => $tasks->filter(fn ($t) => in_array($t->status, [TaskStatus::Completed, TaskStatus::Cancelled], true))->take(10),
        ]);
    }

    public function show(RestockTask $task): View
    {
        $this->authorize('view', $task); // operators only see tasks assigned to them

        return view('modules.restock.operator-tasks-show', ['task' => $task->load(['machine', 'items.slot', 'items.product'])]);
    }

    /** One button: everything on the list is collected from the warehouse (the first collect moves the task to in progress). */
    public function collectAll(RestockTask $task, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('view', $task);

        DB::transaction(function () use ($task, $audit) {
            $locked = RestockTask::whereKey($task->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($locked->status, [TaskStatus::Pending, TaskStatus::InProgress], true) && $locked->operator_id === auth()->id(), 409, 'This task is closed.');

            $count = $locked->items()->whereNull('collected_at')->update(['collected_at' => now()]);

            if ($locked->status === TaskStatus::Pending) {
                $locked->update(['status' => TaskStatus::InProgress, 'started_at' => now()]);
                $audit->log('restock.started', $locked);
            }
            if ($count > 0) {
                $audit->log('restock.collected_all', $locked, ['items' => $count]);
            }
        });

        event(new TaskUpdated($task->refresh()));

        return back();
    }

    /** Tick (or untick) one item as collected from the warehouse. */
    public function collect(RestockTask $task, RestockTaskItem $item, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('view', $task);
        abort_unless($item->restock_task_id === $task->id, 404);

        DB::transaction(function () use ($task, $item, $audit) {
            $locked = RestockTask::whereKey($task->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($locked->status, [TaskStatus::Pending, TaskStatus::InProgress], true) && $locked->operator_id === auth()->id(), 409, 'This task is closed.');

            $item->update(['collected_at' => $item->collected_at ? null : now()]);

            if ($locked->status === TaskStatus::Pending) {
                $locked->update(['status' => TaskStatus::InProgress, 'started_at' => now()]);
                $audit->log('restock.started', $locked);
            }
        });

        event(new TaskUpdated($task->refresh()));

        return back();
    }
}
