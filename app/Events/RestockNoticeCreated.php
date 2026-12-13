<?php

namespace App\Events;

use App\Models\RestockNotice;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** "Notice" pressed (or automatic). Goes to the assigned operator, else every operator of the company, plus the company. */
class RestockNoticeCreated implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(public RestockNotice $notice) {}

    public function broadcastOn(): array
    {
        $machine = $this->notice->machine()->withoutGlobalScopes()->first();

        $operatorIds = $machine?->assigned_operator_id
            ? [$machine->assigned_operator_id]
            : User::where('replenisher_id', $this->notice->replenisher_id)->where('role', 'operator')->pluck('id')->all();

        return [
            new PrivateChannel("replenisher.{$this->notice->replenisher_id}"),
            ...array_map(fn ($id) => new PrivateChannel("operator.$id"), $operatorIds),
        ];
    }

    public function broadcastWith(): array
    {
        return ['notice_id' => $this->notice->id, 'machine_id' => $this->notice->machine_id, 'reason' => $this->notice->reason];
    }
}
