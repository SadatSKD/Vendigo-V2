<?php

namespace Database\Factories;

use App\Enums\ReplenisherStatus;
use App\Enums\Role;
use App\Models\Replenisher;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state (a regular "user").
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '01'.fake()->numerify('#########'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => Role::User,
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => Role::Admin]);
    }

    /** A replenisher user who also owns an (approved by default) company. */
    public function replenisher(ReplenisherStatus $status = ReplenisherStatus::Approved): static
    {
        return $this->state(fn () => ['role' => Role::Replenisher])
            ->afterCreating(function (User $user) use ($status) {
                Replenisher::factory()->create([
                    'owner_user_id' => $user->id,
                    'status' => $status,
                ]);
            });
    }

    /** An operator employed by $company (a new approved company when omitted). Gets a "firstname1234" user_code. */
    public function operator(?Replenisher $company = null): static
    {
        return $this->state(function () use ($company) {
            $name = fake()->firstName();

            return [
                'name' => $name.' '.fake()->lastName(),
                'role' => Role::Operator,
                'user_code' => Str::lower(Str::ascii($name)).fake()->unique()->numerify('####'),
                'replenisher_id' => $company?->id ?? Replenisher::factory(),
            ];
        });
    }

    /** An operator who was invited but has not set a password yet. */
    public function invited(): static
    {
        return $this->state(fn () => [
            'password' => null,
            'email_verified_at' => null,
            'invite_token_hash' => hash('sha256', Str::random(40)),
            'invite_expires_at' => now()->addHours(48),
        ]);
    }
}
