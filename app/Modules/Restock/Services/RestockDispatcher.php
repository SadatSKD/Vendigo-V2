<?php

namespace App\Modules\Restock\Services;

use App\Enums\TaskStatus;
use App\Events\RestockNoticeCreated;
use App\Events\TaskUpdated;
use App\Models\Machine;
use App\Models\RestockTask;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\NotificationService;

/**
 * M3-2: gets a brand-new restock task in front of the right people, in real time.
 * The machine's assigned operator gets the task straight away (on their phone page, with a notification and a toast);
 * with no assigned operator the company is told to pick one. Used by the "Restock notice" button and the auto-generate job.
 */
class RestockDispatcher
{
    public function __construct(private NotificationService $notifications, private AuditLogger $audit) {}

    /** The company pressed the notice again while a task is still open: ping the operator again, live. */
    public function remind(RestockTask $task): bool
    {
        $machine = Machine::withoutTenancy()->find($task->machine_id);
        $operator = $task->operator_id ? User::find($task->operator_id) : null;

        if ($operator) {
            $this->notifications->send($operator, 'restock.assigned', [
                'title' => 'Reminder: restock '.$machine?->name,
                'body' => ($machine?->code ?? 'A machine').' still needs your visit. Open the task.',
                'url' => route('operator.tasks.show', $task),
            ]);
        }
        event(new TaskUpdated($task->refresh()));

        return (bool) $operator;
    }

    /** @return bool true when the task was handed to an operator */
    public function handOff(RestockTask $task): bool
    {
        $task->loadMissing('notice');
        $machine = Machine::withoutTenancy()->find($task->machine_id);

        $operator = $machine?->assigned_operator_id && ! $task->operator_id
            ? User::whereKey($machine->assigned_operator_id)->where('role', 'operator')->where('status', 'active')->where('distributor_id', $task->distributor_id)->first()
            : null;

        if ($operator && $task->status === TaskStatus::Pending) {
            $task->forceFill(['operator_id' => $operator->id, 'scheduled_for' => today()])->save();
            $this->audit->log('restock.auto_assigned', $task, ['operator_id' => $operator->id]);
            $this->notifications->send($operator, 'restock.assigned', [
                'title' => 'New restock task: '.$machine->name,
                'body' => $machine->code.' needs restocking. Open it on your phone.',
                'url' => route('operator.tasks.show', $task),
            ]);
        }

        if ($task->notice) {
            event(new RestockNoticeCreated($task->notice));
        }
        event(new TaskUpdated($task->refresh()));

        if (! $operator && $machine?->distributor?->owner) {
            $this->notifications->send($machine->distributor->owner, 'restock.unassigned', [
                'title' => 'Restock task needs an operator',
                'body' => "{$machine->code} needs restocking but has no operator assigned.",
                'url' => route('company.restock.show', $task),
            ]);
        }

        return (bool) $operator;
    }
}
