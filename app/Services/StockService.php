<?php

namespace App\Services;

use App\Enums\StockSource;
use App\Events\MachineUpdated;
use App\Events\StockChanged;
use App\Exceptions\StockOutOfRange;
use App\Models\Machine;
use App\Models\MachineSlot;
use App\Models\StockEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The ONLY code allowed to change machine_slots.current_qty.
 * Row-locks the slot, validates 0..capacity, writes the stock_entries history, then refreshes the machine status.
 * Owner: Member 1 (M1-2). Signatures are a contract.
 *
 * Order rule: StockService -> MachineStatusService -> events.
 */
class StockService
{
    public function __construct(private MachineStatusService $status) {}

    public function setQuantity(MachineSlot $slot, int $qty, StockSource $source, ?User $by = null): StockEntry
    {
        $entry = DB::transaction(function () use ($slot, $qty, $source, $by) {
            $locked = MachineSlot::whereKey($slot->getKey())->lockForUpdate()->firstOrFail();

            if ($qty < 0 || $qty > $locked->capacity) {
                throw StockOutOfRange::for($locked->slot_code, $qty, $locked->capacity);
            }

            $before = $locked->current_qty;
            $locked->forceFill(['current_qty' => $qty])->save();

            return StockEntry::create([
                'machine_slot_id' => $locked->id,
                'machine_id' => $locked->machine_id,
                'qty_before' => $before,
                'qty_after' => $qty,
                'source' => $source,
                'recorded_by' => $by?->id,
                'recorded_at' => now(),
            ]);
        });

        // Keep the caller's model in step with the database.
        $slot->forceFill(['current_qty' => $entry->qty_after])->syncOriginal();

        $this->refreshMachine($entry->machine_id);
        $this->broadcast($slot, $entry->machine_id);

        return $entry;
    }

    /** Add or remove units (negative = a sale). Fails rather than going below 0 or above capacity. */
    public function adjust(MachineSlot $slot, int $delta, StockSource $source, ?User $by = null): StockEntry
    {
        // Lock first so two simultaneous sales cannot both read the same quantity.
        return DB::transaction(function () use ($slot, $delta, $source, $by) {
            $current = MachineSlot::whereKey($slot->getKey())->lockForUpdate()->firstOrFail()->current_qty;

            return $this->setQuantity($slot, $current + $delta, $source, $by);
        });
    }

    private function broadcast(MachineSlot $slot, int $machineId): void
    {
        $status = Machine::withoutTenancy()->whereKey($machineId)->first()?->operational_status?->value;

        if ($event = StockChanged::for($slot, $status)) {
            event($event);
        }
    }

    private function refreshMachine(int $machineId): void
    {
        if ($machine = Machine::withoutTenancy()->find($machineId)) {
            $before = $machine->operational_status;
            $after = $this->status->refresh($machine);

            // refresh() only broadcasts when the status changed. Stock and product availability changed too,
            // so tell the public finder and map to refetch (public channel, public payload only).
            if ($after === $before) {
                MachineUpdated::dispatch($machine, $before, $after);
            }
        }
    }
}
