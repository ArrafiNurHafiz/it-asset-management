<?php

namespace Database\Factories;

use App\Models\LicenseAssignment;
use App\Models\SoftwareLicense;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LicenseAssignmentFactory extends Factory
{
    protected $model = LicenseAssignment::class;

    public function definition(): array
    {
        return [
            'software_license_id' => SoftwareLicense::factory(),
            'user_id' => User::factory(),
            'assigned_by' => User::factory(),
            'assigned_at' => now(),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
