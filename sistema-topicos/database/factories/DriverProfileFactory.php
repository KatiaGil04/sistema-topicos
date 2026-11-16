<?php

namespace Database\Factories;

use App\Models\DriverProfile;
use App\Models\Personnel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DriverProfile>
 */
class DriverProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'personnel_id' => Personnel::factory(),
            'license_number' => fake()->unique()->bothify('Q########'),
            'license_category' => fake()->randomElement(DriverProfile::LICENSE_CATEGORIES),
            'license_issue_date' => today()->subYears(2)->toDateString(),
            'license_expiration_date' => today()->addYears(3)->toDateString(),
        ];
    }
}
