<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'Laptop',
            'Monitor',
            'Printer',
            'Network Equipment',
            'Software',
            'Keyboard',
            'Mouse',
            'Server',
            'Storage Device',
            'Accessories',
        ]);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->sentence(),
            'status' => 'active',
        ];
    }
}
