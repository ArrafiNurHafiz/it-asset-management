<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class LocationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'code' => strtoupper(fake()->bothify('??-###')),
            'description' => fake()->sentence(),
            'address' => fake()->address(),
            'status' => 'active',
        ];
    }
}
