<?php

namespace App\Modules\Restock\Services;

use App\Enums\NoticeStatus;
use App\Enums\TaskSource;
use App\Enums\TaskStatus;
use App\Models\Machine;
use App\Models\RestockNotice;
use App\Models\RestockTask;
use App\Services\AuditLogger;
use App\Services\MachineStatusService;
use App\Services\RestockSuggester;
use App\Services\SettingsService;
use Illuminate\Support\Facades\DB;

class TaskGenerator
{
    public function __construct(private RestockSuggester $suggester, private SettingsService $settings, private AuditLogger $audit, private MachineStatusService $status, private RestockDispatcher $dispatcher) {}

    public function generate(Machine $machine, bool $automatic = true): ?RestockTask
    {
        $task = $this->create($machine, $automatic);
        // After the transaction has committed, tell the operator (real time) or the company (needs an operator).
        if ($task) {
            $this->dispatcher->handOff($task);
        }

        return $task;
    }

    private function create(Machine $machine, bool $automatic): ?RestockTask
    {
        return DB::transaction(function () use ($machine, $automatic) {
            $machine = Machine::query()->whereKey($machine->id)->lockForUpdate()->firstOrFail();
            if (! $machine->isSelling() || ! $machine->distributor?->isApproved()) {
                return null;
            }
            $busy = $machine->restockTasks()->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value])
                ->with('items')->get()->flatMap(fn ($task) => $task->items->pluck('machine_slot_id'))->unique();
            $rows = $this->suggester->forMachine($machine, all: ! $automatic)->filter(fn ($row) => $row['product']?->is_active
                && ! $busy->contains($row['slot']->id)
                && (! $automatic || $row['current'] <= $this->settings->lowStockThreshold($row['slot'], $machine)));
            if ($rows->isEmpty()) {
                return null;
            }
            // A notice is shared only with an unlinked task; other open jobs must not lose their notice.
            $notice = $machine->restockNotices()->whereIn('status', [NoticeStatus::Open->value, NoticeStatus::Acknowledged->value])
                ->whereDoesntHave('tasks', fn ($q) => $q->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value]))->first();
            if (! $notice) {
                $notice = RestockNotice::create(['machine_id' => $machine->id, 'distributor_id' => $machine->distributor_id,
                    'created_by' => $automatic ? null : auth()->id(), 'reason' => $automatic ? 'Automatic low-stock detection' : 'Manual restock request']);
            }
            $task = RestockTask::create(['machine_id' => $machine->id, 'distributor_id' => $machine->distributor_id,
                'notice_id' => $notice->id, 'source' => $automatic ? TaskSource::Auto : TaskSource::Manual,
                'status' => TaskStatus::Pending, 'scheduled_for' => today()]);
            foreach ($rows as $row) {
                $task->items()->create(['machine_slot_id' => $row['slot']->id, 'product_id' => $row['product']->id, 'suggested_qty' => $row['suggested']]);
            }
            $notice->update(['status' => NoticeStatus::Acknowledged]);
            $this->audit->log('restock.created', $task, ['source' => $task->source->value]);
            $this->status->refresh($machine);

            return $task;
        });
    }

    public function scan(): int
    {
        $count = 0;
        Machine::active()->whereNotNull('distributor_id')->chunkById(100, function ($machines) use (&$count) {
            foreach ($machines as $machine) {
                if ($this->generate($machine)) {
                    $count++;
                }
            }
        });

        return $count;
    }
}
