<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\Maintenance;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

class MaintenanceFactory extends Factory
{
    protected $model = Maintenance::class;

    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'vendor_id' => Vendor::factory(),
            'type' => fake()->randomElement(['preventive', 'corrective', 'upgrade', 'inspection']),
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->paragraph(),
            'maintenance_date' => fake()->dateTimeBetween('-1 month', '+1 month'),
            'completion_date' => null,
            'cost' => fake()->optional()->randomFloat(2, 100000, 10000000),
            'status' => 'scheduled',
            'priority' => fake()->randomElement(['low', 'medium', 'high', 'critical']),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
