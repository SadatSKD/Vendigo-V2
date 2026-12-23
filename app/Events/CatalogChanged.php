<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A product or a machine's slot layout changed (price, name, hidden, slot assigned, capacity...).
 * Private to the owning company and the admin, so open catalog and slot pages refresh themselves.
 * The public finder, map and simulator are told separately through MachineUpdated.
 */
class CatalogChanged implements ShouldBroadcast
{
    use Dispatchable;

    public function __construct(public int $distributorId, public string $what, public ?int $machineId = null) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("distributor.{$this->distributorId}"), new PrivateChannel('admin')];
    }

    public function broadcastWith(): array
    {
        return ['what' => $this->what, 'machine_id' => $this->machineId];
    }
}
