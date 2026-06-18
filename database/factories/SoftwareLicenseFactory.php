<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\SoftwareLicense;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

class SoftwareLicenseFactory extends Factory
{
    protected $model = SoftwareLicense::class;

    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'product_key' => strtoupper(fake()->bothify('?????-?????-?????-?????-?????')),
            'vendor_id' => Vendor::factory(),
            'category_id' => Category::factory(),
            'seats' => fake()->numberBetween(1, 100),
            'used_seats' => 0,
            'purchase_date' => fake()->date(),
            'expiry_date' => fake()->dateTimeBetween('+1 year', '+5 years')->format('Y-m-d'),
            'license_type' => fake()->randomElement(['perpetual', 'subscription', 'annual']),
            'cost' => fake()->randomFloat(2, 500000, 50000000),
            'status' => 'active',
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
