<?php

namespace App\Events;

use App\Models\Fault;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** A fault was reported or changed status. Company, the assigned operator (if any) and admin. */
class FaultUpdated implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(public Fault $fault) {}

    public function broadcastOn(): array
    {
        return array_values(array_filter([
            new PrivateChannel('admin'),
            $this->fault->distributor_id ? new PrivateChannel("distributor.{$this->fault->distributor_id}") : null,
            $this->fault->assigned_to ? new PrivateChannel("operator.{$this->fault->assigned_to}") : null,
        ]));
    }

    public function broadcastWith(): array
    {
        return ['fault_id' => $this->fault->id, 'status' => $this->fault->status->value];
    }
}
