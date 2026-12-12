<?php

namespace Database\Factories;

use App\Enums\PaymentKind;
use App\Enums\PaymentStatus;
use App\Models\MachineApplication;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'payer_user_id' => User::factory(),
            'payable_type' => (new MachineApplication)->getMorphClass(),
            'payable_id' => MachineApplication::factory(),
            'kind' => PaymentKind::ApplicationFee,
            'amount' => 5000,
            'currency' => 'BDT',
            'gateway' => 'sslcommerz',
            'tran_id' => 'VND'.now()->format('ymd').strtoupper(fake()->unique()->bothify('????####')),
            'status' => PaymentStatus::Pending,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'status' => PaymentStatus::Paid,
            'method' => fake()->randomElement(['bkash', 'visa', 'mastercard']),
            'val_id' => fake()->numerify('################'),
            'paid_at' => now(),
            'receipt_no' => 'RCT-'.now()->format('Ymd').'-'.fake()->unique()->numerify('####'),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn () => ['status' => PaymentStatus::Failed]);
    }
}
