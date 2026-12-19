<?php

namespace App\Modules\Restock\Http\Controllers;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Modules\Restock\Services\RestockDispatcher;
use App\Modules\Restock\Services\TaskGenerator;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * M3-2 "Restock notice" button (distributor, on one of their machines): optionally picks the operator, creates a task listing every
 * slot that is not full, hands it to the operator at once and tells everyone live. The operator sees the stock and decides what to
 * load first, so the company can always send a notice. If a task is already open, the operator is reminded instead of refused.
 */
class RestockNoticeController extends Controller
{
    public function store(Request $request, Machine $machine, TaskGenerator $generator, RestockDispatcher $dispatcher, AuditLogger $audit): RedirectResponse
    {
        $user = auth()->user();
        abort_unless($user->isDistributor() && $user->ownedDistributor?->isApproved() && $user->companyId() === $machine->distributor_id, 403);

        $data = $request->validate([
            'operator_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'operator')->where('status', 'active')->where('distributor_id', $machine->distributor_id)],
        ]);

        // Choosing a different operator moves the machine to them first, so the task goes to the right phone.
        $handedToNew = false;
        if (! empty($data['operator_id']) && (int) $data['operator_id'] !== (int) $machine->assigned_operator_id) {
            $newId = (int) $data['operator_id'];

            // Someone already out doing the job cannot have it taken away mid-visit.
            $started = $machine->restockTasks()->where('status', TaskStatus::InProgress->value)->where('operator_id', '!=', $newId)->with('operator:id,name')->first();
            if ($started) {
                return back()->with('warning', "{$started->operator?->name} has already started the open task for {$machine->code}. Let them finish it or cancel it first, then pick another operator.");
            }

            $before = $machine->assigned_operator_id;
            $machine->forceFill(['assigned_operator_id' => $newId])->save();
            $audit->log('machine.operator_assigned', $machine, ['before' => $before, 'after' => $newId]);

            // Tasks that nobody has started yet follow the machine to the new operator, who is told live.
            foreach ($machine->restockTasks()->where('status', TaskStatus::Pending->value)->where(fn ($q) => $q->whereNull('operator_id')->orWhere('operator_id', '!=', $newId))->get() as $pending) {
                $pending->forceFill(['operator_id' => null])->save();
                $handedToNew = $dispatcher->handOff($pending) || $handedToNew;
            }
        }

        $task = $generator->generate($machine->refresh(), false);

        if (! $task && $handedToNew) {
            return back()->with('success', 'The open restock task was moved to the new operator, and they have it on their phone now.');
        }

        if (! $task) {
            $open = $machine->restockTasks()->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value])->latest('id')->first();

            if ($open) {
                $sent = $dispatcher->remind($open);

                return back()->with('success', $sent
                    ? 'A restock task is already open. Reminder sent to the operator.'
                    : 'A restock task is already open but has no operator yet. Pick one to send it out.');
            }

            return back()->with('warning', "{$machine->code} has no slots with a product that can take more stock. Set products and capacities under Slots.");
        }

        $handedOver = $task->refresh()->operator_id !== null;

        return back()->with('success', $handedOver
            ? "Notice sent. {$task->operator->name} has the task on their phone now."
            : 'Notice created. Pick an operator to send it out.');
    }
}
