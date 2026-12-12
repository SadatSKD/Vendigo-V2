<?php

namespace App\Events;

use App\Models\MachineApplication;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** An application changed status. Goes to the applicant's own private channel. */
class ApplicationUpdated implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(public MachineApplication $application) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("App.Models.User.{$this->application->applicant_user_id}")];
    }

    public function broadcastWith(): array
    {
        return ['application_id' => $this->application->id, 'status' => $this->application->status->value];
    }
}
