<?php

namespace Database\Factories;

use App\Enums\TaskSource;
use App\Enums\TaskStatus;
use App\Models\Machine;
use App\Models\RestockTask;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RestockTask> */
class RestockTaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'machine_id' => Machine::factory()->active(),
            'replenisher_id' => fn (array $a) => Machine::find($a['machine_id'])->replenisher_id,
            'source' => TaskSource::Manual,
            'status' => TaskStatus::Pending,
            'scheduled_for' => today(),
        ];
    }

    public function inProgress(): static
    {
        return $this->state(fn () => ['status' => TaskStatus::InProgress, 'started_at' => now()]);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => TaskStatus::Completed,
            'started_at' => now()->subHour(),
            'completed_at' => now(),
        ]);
    }
}
