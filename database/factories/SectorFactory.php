<?php

namespace Database\Factories;

use App\Models\District;
use App\Models\Sector;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sector>
 */
class SectorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'district_id' => District::factory(),
            'name' => 'Sector '.fake()->unique()->word(),
            'status' => Sector::STATUS_ACTIVE,
        ];
    }
}
