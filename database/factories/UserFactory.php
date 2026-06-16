<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'     => fake()->name(),
            'email'    => fake()->unique()->safeEmail(),
            'password' => Hash::make('password'),
            'currency' => fake()->randomElement(['BRL', 'USD', 'EUR', 'GBP', 'JPY']),
            'country'  => fake()->randomElement(['BR', 'US', 'DE', 'GB', 'JP']),
            'role'     => 'employee',
        ];
    }

    public function finance(): static
    {
        return $this->state(['role' => 'finance']);
    }

    public function employee(): static
    {
        return $this->state(['role' => 'employee']);
    }
}
