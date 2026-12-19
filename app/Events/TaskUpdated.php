<?php

namespace App\Events;

use App\Models\RestockTask;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** A restock task changed status. Goes to the company and the assigned operator. */
class TaskUpdated implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(public RestockTask $task) {}

    public function broadcastOn(): array
    {
        return array_values(array_filter([
            new PrivateChannel("replenisher.{$this->task->replenisher_id}"),
            $this->task->operator_id ? new PrivateChannel("operator.{$this->task->operator_id}") : null,
        ]));
    }

    public function broadcastWith(): array
    {
        return ['task_id' => $this->task->id, 'status' => $this->task->status->value];
    }
}
