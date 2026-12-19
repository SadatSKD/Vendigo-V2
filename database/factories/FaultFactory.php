<?php

namespace Database\Factories;

use App\Enums\FaultSource;
use App\Enums\FaultStatus;
use App\Enums\FaultType;
use App\Enums\Severity;
use App\Models\Fault;
use App\Models\Machine;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Fault> */
class FaultFactory extends Factory
{
    public function definition(): array
    {
        $type = fake()->randomElement(FaultType::cases());

        return [
            'machine_id' => Machine::factory()->active(),
            'distributor_id' => fn (array $a) => Machine::find($a['machine_id'])->distributor_id,
            'reported_by' => null,
            'reporter_name' => fake()->name(),
            'reporter_contact' => '01'.fake()->numerify('#########'),
            'source' => FaultSource::Qr,
            'type' => $type,
            'category' => $type->category(),
            'severity' => fake()->randomElement(Severity::cases()),
            'description' => fake()->sentence(10),
            'status' => FaultStatus::Reported,
        ];
    }

    /** Force a specific type; keeps category consistent. */
    public function ofType(FaultType $type): static
    {
        return $this->state(fn () => ['type' => $type, 'category' => $type->category()]);
    }

    public function reportedBy(User $user): static
    {
        return $this->state(fn () => [
            'reported_by' => $user->id,
            'reporter_name' => $user->name,
            'source' => FaultSource::Web,
        ]);
    }

    public function escalated(): static
    {
        return $this->state(fn () => ['status' => FaultStatus::Escalated, 'escalated_at' => now()]);
    }

    public function resolved(): static
    {
        return $this->state(fn () => [
            'status' => FaultStatus::Resolved,
            'resolution_notes' => 'Cleared the jam and tested.',
            'resolved_at' => now(),
        ]);
    }
}
