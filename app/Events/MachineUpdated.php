<?php

namespace App\Events;

use App\Enums\OperationalStatus;
use App\Models\Machine;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A machine's status changed. Public channel `machines`: every map pin and the finder recolour live.
 * Payload is public information only.
 */
class MachineUpdated implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Machine $machine,
        public ?OperationalStatus $previous = null,
        public ?OperationalStatus $current = null,
    ) {}

    public function broadcastOn(): array
    {
        return [new Channel('machines')];
    }

    public function broadcastAs(): string
    {
        return 'MachineUpdated';
    }

    public function broadcastWith(): array
    {
        return [
            'machine_id' => $this->machine->id,
            'code' => $this->machine->code,
            'lifecycle' => $this->machine->lifecycle->value,
            'operational_status' => $this->current?->value,
        ];
    }
}
