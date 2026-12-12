<?php

namespace App\Events;

use App\Models\MachineSlot;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

/** A slot's quantity changed. Private to the owning company (`replenisher.{id}`). Fired by StockService. */
class StockChanged implements ShouldBroadcast
{
    use Dispatchable;

    public function __construct(
        public int $replenisherId,
        public int $machineId,
        public string $slotCode,
        public int $qty,
        public ?string $machineStatus,
    ) {}

    public static function for(MachineSlot $slot, ?string $machineStatus): ?self
    {
        $companyId = $slot->machine()->withoutGlobalScopes()->value('replenisher_id');

        return $companyId ? new self($companyId, $slot->machine_id, $slot->slot_code, $slot->current_qty, $machineStatus) : null;
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel("replenisher.{$this->replenisherId}")];
    }

    public function broadcastWith(): array
    {
        return ['machine_id' => $this->machineId, 'slot_code' => $this->slotCode, 'qty' => $this->qty, 'status' => $this->machineStatus];
    }
}
