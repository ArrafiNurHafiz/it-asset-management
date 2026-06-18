<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AssetAssignmentFactory extends Factory
{
    protected $model = AssetAssignment::class;

    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'user_id' => User::factory(),
            'assigned_by' => User::factory(),
            'assigned_at' => now(),
            'returned_at' => null,
            'expected_return_at' => fake()->optional()->dateTimeBetween('+1 day', '+30 days'),
            'condition_on_assign' => fake()->optional()->sentence(),
            'condition_on_return' => null,
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
