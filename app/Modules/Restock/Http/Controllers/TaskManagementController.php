<?php

namespace App\Modules\Restock\Http\Controllers;

use App\Enums\NoticeStatus;
use App\Enums\TaskStatus;
use App\Events\TaskUpdated;
use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Models\RestockNotice;
use App\Models\RestockTask;
use App\Models\User;
use App\Modules\Restock\Http\Requests\RestockActionRequest;
use App\Modules\Restock\Services\TaskGenerator;
use App\Services\AuditLogger;
use App\Services\MachineStatusService;
use App\Services\NotificationService;
use App\Services\ReplenishmentRecorder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskManagementController extends Controller
{
    private function area(Request $request): string
    {
        return $request->user()->isAdmin() ? 'admin' : ($request->user()->isOperator() ? 'operator' : 'company');
    }

    private function manager(User $user, ?int $companyId = null): void
    {
        abort_unless($user->isAdmin() || ($user->isDistributor() && $user->ownedDistributor?->isApproved()
            && ($companyId === null || $user->companyId() === $companyId)), 403);
    }

    private function viewTask(User $user, RestockTask $task): void
    {
        $this->authorize('view', $task);
        abort_unless($user->isAdmin() || ($user->companyId() === $task->distributor_id
            && ($user->isDistributor() || ($user->isOperator() && $task->operator_id === $user->id))), 403);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', RestockTask::class);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', 'in:pending,assigned,in_progress,completed,cancelled'], 'operator' => ['nullable', 'string', 'max:100']]);
        $user = $request->user();
        $tasks = RestockTask::query()->with(['machine', 'operator'])->withCount('items')
            ->when($user->isOperator(), fn ($q) => $q->where('operator_id', $user->id))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->whereHas('machine', fn ($m) => $m->where(fn ($m) => $m->where('code', 'like', '%'.$term.'%')->orWhere('name', 'like', '%'.$term.'%'))))
            ->when($filters['operator'] ?? null, fn ($q, $term) => $q->whereHas('operator', fn ($u) => $u->where('name', 'like', '%'.$term.'%')))
            ->when($filters['status'] ?? null, fn ($q, $status) => $status === 'assigned' ? $q->where('status', 'pending')->whereNotNull('operator_id') : $q->where('status', $status))
            ->orderByRaw("case when status in ('pending','in_progress') then 0 else 1 end")->latest('id')->paginate(20)->withQueryString();
        $machines = $user->isOperator() ? collect() : Machine::active()->whereNotNull('distributor_id')->orderBy('code')->get();
        $notices = $user->isOperator() ? collect() : RestockNotice::with('machine')->where('status', '!=', 'closed')->latest()->limit(30)->get();

        return view('modules.restock.management-index', compact('tasks', 'machines', 'notices') + ['area' => $this->area($request)]);
    }

    public function show(Request $request, RestockTask $task)
    {
        $this->viewTask($request->user(), $task);
        $task->load(['machine', 'items.slot', 'items.product', 'operator']);
        $operators = $request->user()->isOperator() ? collect() : User::where('role', 'operator')->where('status', 'active')->where('distributor_id', $task->distributor_id)->orderBy('name')->get();

        return view('modules.restock.management-show', compact('task', 'operators') + ['area' => $this->area($request)]);
    }

    public function generate(Request $request, TaskGenerator $generator)
    {
        $this->manager($request->user());
        $count = $generator->scan();

        return back()->with('status', 'Created '.$count.' new restock task(s).');
    }

    public function store(Request $request, TaskGenerator $generator)
    {
        $this->manager($request->user());
        $data = $request->validate(['machine_code' => ['required', 'string', 'max:100']]);
        $machine = Machine::where('code', $data['machine_code'])->firstOrFail();
        $this->manager($request->user(), $machine->distributor_id);
        $task = $generator->generate($machine, false);
        if (! $task) {
            return back()->withErrors(['machine_code' => 'No eligible unplanned slots on this machine.']);
        }

        return redirect()->route($this->area($request).'.restock.show', $task)->with('status', 'Restock task created.');
    }

    private function locked(RestockTask $task, User $actor, callable $action)
    {
        return DB::transaction(function () use ($task, $actor, $action) {
            $machine = Machine::whereKey($task->machine_id)->lockForUpdate()->firstOrFail();
            $locked = RestockTask::whereKey($task->id)->lockForUpdate()->firstOrFail();
            $this->viewTask($actor, $locked);
            abort_unless($machine->distributor_id === $locked->distributor_id, 409, 'Machine ownership changed.');

            return $action($locked, $machine);
        });
    }

    private function pending(RestockTask $task): void
    {
        if ($task->status !== TaskStatus::Pending) {
            $this->fail('task', 'Only pending tasks can be edited or assigned.');
        }
    }

    private function activeMachine(Machine $machine): void
    {
        if (! $machine->isSelling() || ! $machine->distributor?->isApproved()) {
            $this->fail('task', 'Machine or company is not active.');
        }
    }

    public function edit(RestockActionRequest $request, RestockTask $task, AuditLogger $audit)
    {
        $this->manager($request->user(), $task->distributor_id);
        $this->locked($task, $request->user(), function ($task, $machine) use ($request, $audit) {
            $this->pending($task);
            $this->activeMachine($machine);
            $items = $task->items()->get()->keyBy('id');
            foreach ($request->validated('quantities') as $id => $qty) {
                $item = $items->get($id);
                $slot = $item ? $machine->slots()->whereKey($item->machine_slot_id)->lockForUpdate()->first() : null;
                if (! $slot || $slot->product_id !== $item->product_id || $qty > $slot->capacity - $slot->current_qty) {
                    $this->fail('quantities', 'Invalid item or suggested quantity exceeds free capacity.');
                }
                $item->update(['suggested_qty' => (int) $qty]);
            }
            $audit->log('restock.edited', $task);
        });

        return back()->with('status', 'Suggested quantities updated.');
    }

    public function assign(RestockActionRequest $request, RestockTask $task, AuditLogger $audit, NotificationService $notifications)
    {
        $this->manager($request->user(), $task->distributor_id);
        $this->locked($task, $request->user(), function ($task, $machine) use ($request, $audit, $notifications) {
            $this->pending($task);
            $this->activeMachine($machine);
            $data = $request->validated();
            $operator = User::whereKey($data['operator_id'])->where('distributor_id', $task->distributor_id)->where('role', 'operator')->where('status', 'active')->first();
            if (! $operator) {
                $this->fail('operator_id', 'Choose an active operator from this company.');
            }
            $task->update(['operator_id' => $operator->id, 'scheduled_for' => $data['scheduled_for']]);
            $audit->log('restock.assigned', $task, ['operator_id' => $operator->id]);
            $notifications->send($operator, 'restock.assigned', ['title' => 'Restock task assigned', 'body' => $machine->code, 'url' => route('operator.tasks.show', $task)]);
        });

        return back()->with('status', 'Task assigned successfully.');
    }

    public function start(Request $request, RestockTask $task, AuditLogger $audit)
    {
        $this->locked($task, $request->user(), function ($task, $machine) use ($audit) {
            $this->pending($task);
            $this->activeMachine($machine);
            if (! $task->operator_id) {
                $this->fail('task', 'Assign an operator before starting.');
            }
            $task->update(['status' => TaskStatus::InProgress, 'started_at' => now()]);
            $audit->log('restock.started', $task);
        });

        return back()->with('status', 'Restocking started.');
    }

    public function cancel(Request $request, RestockTask $task, AuditLogger $audit, MachineStatusService $status)
    {
        $this->manager($request->user(), $task->distributor_id);
        $this->locked($task, $request->user(), function ($task, $machine) use ($audit, $status) {
            if (! in_array($task->status, [TaskStatus::Pending, TaskStatus::InProgress], true)) {
                $this->fail('task', 'Task is already closed.');
            }
            $task->update(['status' => TaskStatus::Cancelled]);
            if ($task->notice && ! $task->notice->tasks()->whereIn('status', ['pending', 'in_progress'])->exists()) {
                $task->notice->update(['status' => NoticeStatus::Closed]);
            }
            $audit->log('restock.cancelled', $task);
            $status->refresh($machine);
        });

        return back()->with('status', 'Task cancelled.');
    }

    public function complete(RestockActionRequest $request, RestockTask $task, ReplenishmentRecorder $recorder, MachineStatusService $status)
    {
        $this->locked($task, $request->user(), function ($task, $machine) use ($request, $recorder, $status) {
            $this->activeMachine($machine);
            if ($task->status !== TaskStatus::InProgress || ! $task->operator_id || $task->replenishment()->exists()) {
                $this->fail('task', 'Start an assigned, unfinished task first.');
            }
            $items = $task->items()->get()->keyBy('id');
            $quantities = $request->validated('quantities');
            if (count($quantities) !== $items->count() || array_sum($quantities) <= 0) {
                $this->fail('quantities', 'Enter actual quantities for every item, with at least one unit added.');
            }
            $payload = [];
            foreach ($quantities as $id => $qty) {
                $item = $items->get($id);
                $slot = $item ? $machine->slots()->whereKey($item->machine_slot_id)->lockForUpdate()->first() : null;
                if (! $slot || $slot->product_id !== $item->product_id || $qty > $slot->capacity - $slot->current_qty) {
                    $this->fail('quantities', 'Invalid item or actual quantity exceeds free capacity.');
                }
                $payload[] = ['slot_id' => $slot->id, 'qty_added' => (int) $qty];
            }
            // Existing recorder writes replenishment history and changes stock through StockService.
            $assignedOperator = User::whereKey($task->operator_id)->where('distributor_id', $task->distributor_id)->where('role', 'operator')->firstOrFail();
            $recorder->record($task, $payload, $assignedOperator);
            $status->refresh($machine->refresh());
            $owner = $machine->distributor?->owner;
            if ($owner) {
                app(NotificationService::class)->send($owner, 'restock.completed', ['title' => $machine->code.' restocked', 'body' => $request->user()->name.' finished the restock.', 'url' => route('company.restock.show', $task)]);
            }
            event(new TaskUpdated($task->refresh()));
        });

        return back()->with('status', 'Task completed and stock updated.');
    }
}
