<?php

namespace Database\Factories;

use App\Enums\AllocationStatus;
use App\Models\Machine;
use App\Models\MachineAllocation;
use App\Models\Replenisher;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MachineAllocation> */
class MachineAllocationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'machine_id' => Machine::factory(),
            'replenisher_id' => Replenisher::factory(),
            'starts_at' => now()->subMonths(2),
            'valid_until' => now()->addMonths(10),
            'status' => AllocationStatus::Active,
            'fee_waived' => false,
        ];
    }

    public function pendingPayment(): static
    {
        return $this->state(fn () => [
            'status' => AllocationStatus::PendingPayment,
            'starts_at' => null,
            'valid_until' => null,
        ]);
    }

    public function expiringIn(int $days): static
    {
        return $this->state(fn () => ['valid_until' => now()->addDays($days)]);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'status' => AllocationStatus::Expired,
            'valid_until' => now()->subDay(),
        ]);
    }

    public function suspended(string $reason = 'Suspended by Vendigo'): static
    {
        return $this->state(fn () => [
            'status' => AllocationStatus::Suspended,
            'suspended_reason' => $reason,
        ]);
    }
}
