<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id'                  => User::factory(),
            'amount_local'             => fake()->randomFloat(2, 10, 10000),
            'currency_local'           => fake()->randomElement(['BRL', 'USD', 'GBP', 'JPY', 'NGN']),
            'amount_eur'               => fake()->randomFloat(2, 1, 2000),
            'exchange_rate'            => fake()->randomFloat(6, 1, 6),
            'exchange_rate_source'     => 'exchangerate-api.com',
            'exchange_rate_fetched_at' => now(),
            'status'                   => 'pending',
            'expires_at'               => now()->addHours(48),
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => 'pending']);
    }

    public function approved(): static
    {
        return $this->state([
            'status'      => 'approved',
            'approved_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state([
            'status'           => 'rejected',
            'approved_at'      => now(),
            'rejection_reason' => fake()->sentence(),
        ]);
    }

    public function expired(): static
    {
        return $this->state([
            'status'     => 'expired',
            'expires_at' => now()->subHours(49),
        ]);
    }
}
