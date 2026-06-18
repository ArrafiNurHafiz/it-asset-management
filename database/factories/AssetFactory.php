<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\Category;
use App\Models\Department;
use App\Models\Location;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

class AssetFactory extends Factory
{
    protected $model = Asset::class;

    public function definition(): array
    {
        static $counter = 0;
        $counter++;

        return [
            'asset_tag' => 'AST-' . str_pad((string) $counter, 5, '0', STR_PAD_LEFT),
            'name' => fake()->words(3, true),
            'model' => fake()->bothify('Model-??-####'),
            'serial_number' => strtoupper(fake()->bothify('SN-?????-#####')),
            'category_id' => Category::factory(),
            'location_id' => Location::factory(),
            'department_id' => Department::factory(),
            'vendor_id' => Vendor::factory(),
            'purchase_date' => fake()->date(),
            'purchase_price' => fake()->randomFloat(2, 1000000, 50000000),
            'warranty_expiry' => fake()->dateTimeBetween('+1 year', '+5 years')->format('Y-m-d'),
            'status' => 'available',
            'description' => fake()->sentence(),
            'specifications' => json_encode(['ram' => '16GB', 'storage' => '512GB']),
            'photo' => null,
            'qr_code' => null,
            'notes' => fake()->sentence(),
        ];
    }
}
