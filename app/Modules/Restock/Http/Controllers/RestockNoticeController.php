<?php

namespace App\Modules\Restock\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Modules\Restock\Services\TaskGenerator;
use Illuminate\Http\RedirectResponse;

/**
 * M3-2 "Restock notice" button (replenisher, on one of their machines): creates a notice and a task with suggested
 * quantities, hands it to the machine's operator at once, and tells everyone live.
 */
class RestockNoticeController extends Controller
{
    public function store(Machine $machine, TaskGenerator $generator): RedirectResponse
    {
        $user = auth()->user();
        abort_unless($user->isReplenisher() && $user->ownedReplenisher?->isApproved() && $user->companyId() === $machine->replenisher_id, 403);

        $task = $generator->generate($machine, false);

        if (! $task) {
            return back()->with('warning', "{$machine->code} has nothing to restock right now: it is not selling, or every slot already has an open task.");
        }

        $handedOver = $task->refresh()->operator_id !== null;

        return back()->with('success', $handedOver
            ? "Notice sent. {$task->operator->name} has the task on their phone now."
            : 'Notice created. Assign an operator to send it out.');
    }
}
