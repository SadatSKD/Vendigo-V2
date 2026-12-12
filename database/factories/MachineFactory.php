<?php

namespace Database\Factories;

use App\Enums\MachineLifecycle;
use App\Enums\OperationalStatus;
use App\Models\Machine;
use App\Models\Replenisher;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Machine> */
class MachineFactory extends Factory
{
    public function definition(): array
    {
        $areas = ['Gulshan', 'Banani', 'Dhanmondi', 'Mirpur', 'Uttara', 'Motijheel', 'Mohakhali', 'Farmgate', 'Bashundhara', 'Badda'];
        $area = fake()->randomElement($areas);

        return [
            'code' => 'VND-'.str_pad((string) fake()->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'name' => $area.' '.fake()->randomElement(['Metro Station', 'Mall', 'University Gate', 'Hospital Lobby', 'Office Tower']),
            'model' => fake()->randomElement(['VM-200', 'VM-350', 'SnackPro 8', 'CoolBox 6']),
            'address' => fake()->buildingNumber().' '.fake()->streetName().', '.$area.', Dhaka',
            // Dhaka bounding box
            'lat' => fake()->randomFloat(7, 23.70, 23.90),
            'lng' => fake()->randomFloat(7, 90.35, 90.45),
            'contact_name' => fake()->name(),
            'contact_phone' => '01'.fake()->numerify('#########'),
            'lifecycle' => MachineLifecycle::Available,
            'operational_status' => null,
            'replenisher_id' => null,
        ];
    }

    /** Vendigo pool machine, nobody holds it (the default). */
    public function available(): static
    {
        return $this->state(fn () => [
            'lifecycle' => MachineLifecycle::Available,
            'replenisher_id' => null,
            'operational_status' => null,
        ]);
    }

    public function reserved(?Replenisher $company = null): static
    {
        return $this->state(fn () => [
            'lifecycle' => MachineLifecycle::Reserved,
            'replenisher_id' => $company?->id ?? Replenisher::factory(),
            'operational_status' => null,
        ]);
    }

    /** Selling, reporting normally. */
    public function active(?Replenisher $company = null): static
    {
        return $this->state(fn () => [
            'lifecycle' => MachineLifecycle::Active,
            'replenisher_id' => $company?->id ?? Replenisher::factory(),
            'operational_status' => OperationalStatus::Normal,
            'last_reported_at' => now()->subMinutes(fake()->numberBetween(1, 30)),
        ]);
    }

    public function suspended(?Replenisher $company = null): static
    {
        return $this->state(fn () => [
            'lifecycle' => MachineLifecycle::Suspended,
            'replenisher_id' => $company?->id ?? Replenisher::factory(),
            'operational_status' => null,
        ]);
    }

    /** Active but silent for $hours hours. */
    public function offline(int $hours = 30, ?Replenisher $company = null): static
    {
        return $this->active($company)->state(fn () => [
            'operational_status' => OperationalStatus::Offline,
            'last_reported_at' => now()->subHours($hours),
        ]);
    }

    public function retired(): static
    {
        return $this->state(fn () => ['lifecycle' => MachineLifecycle::Retired]);
    }
}
