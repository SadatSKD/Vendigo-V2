<?php

namespace App\Services;

use App\Enums\NoticeStatus;
use App\Enums\StockSource;
use App\Enums\TaskStatus;
use App\Models\MachineSlot;
use App\Models\Replenishment;
use App\Models\RestockTask;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Finishes a restock task: records the replenishment, raises stock through StockService, completes the task.
 * Owner: Member 4 (M4-2), called by Member 3 (M3-2). Keep the signature.
 *
 * $items = [['slot_id' => 12, 'qty_added' => 6], ...]
 */
class ReplenishmentRecorder
{
    public function __construct(private StockService $stock, private AuditLogger $audit) {}

    public function record(RestockTask $task, array $items, User $operator): Replenishment
    {
        return DB::transaction(function () use ($task, $items, $operator) {
            if (Replenishment::where('restock_task_id', $task->id)->exists()) {
                throw ValidationException::withMessages(['task' => 'This restock task already has a completed history entry.']);
            }

            $replenishment = Replenishment::create([
                'restock_task_id' => $task->id,
                'machine_id' => $task->machine_id,
                'replenisher_id' => $task->replenisher_id, // explicit: the task's company
                'operator_id' => $operator->id,
                'performed_at' => now(),
            ]);

            foreach ($items as $item) {
                $slot = MachineSlot::where('machine_id', $task->machine_id)->findOrFail($item['slot_id']);
                $before = $slot->current_qty;

                $this->stock->setQuantity($slot, $before + (int) $item['qty_added'], StockSource::Restock, $operator);

                $replenishment->items()->create([
                    'machine_slot_id' => $slot->id,
                    'product_id' => $slot->product_id,
                    'qty_before' => $before,
                    'qty_added' => (int) $item['qty_added'],
                    'qty_after' => $slot->current_qty,
                ]);

                $task->items()->where('machine_slot_id', $slot->id)->update([
                    'restocked_qty' => (int) $item['qty_added'],
                    'done_at' => now(),
                ]);
            }

            $task->forceFill(['status' => TaskStatus::Completed, 'completed_at' => now()])->save();
            $task->notice?->forceFill(['status' => NoticeStatus::Closed])->save();

            $this->audit->log('restock.completed', $task, ['replenishment_id' => $replenishment->id, 'slots' => count($items)]);

            return $replenishment;
        });
    }
}
