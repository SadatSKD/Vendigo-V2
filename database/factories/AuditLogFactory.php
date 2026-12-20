<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AuditLog> */
class AuditLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'action' => fake()->randomElement(['auth.login', 'machine.updated', 'stock.updated', 'fault.status_changed', 'settings.updated']),
            'meta' => ['note' => fake()->sentence(4)],
            'ip' => fake()->ipv4(),
            'user_agent' => 'Mozilla/5.0 (factory)',
            'created_at' => now()->subMinutes(fake()->numberBetween(1, 5000)),
        ];
    }
}
