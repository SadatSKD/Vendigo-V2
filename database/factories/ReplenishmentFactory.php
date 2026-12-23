<?php

namespace Database\Factories;

use App\Models\Machine;
use App\Models\Replenishment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Replenishment> */
class ReplenishmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'machine_id' => Machine::factory()->active(),
            'distributor_id' => fn (array $a) => Machine::find($a['machine_id'])->distributor_id,
            'operator_id' => fn (array $a) => User::factory()->operator(
                Machine::find($a['machine_id'])->distributor
            )->create()->id,
            'performed_at' => now()->subHours(fake()->numberBetween(1, 240)),
        ];
    }
}
