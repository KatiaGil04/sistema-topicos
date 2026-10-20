<?php

namespace Database\Factories;

use App\Models\Sector;
use App\Models\Zone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Zone>
 */
class ZoneFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sector_id' => Sector::factory(),
            'name' => 'Zona '.fake()->unique()->word(),
            // Cuadrado de ~110 m de lado en José Leonardo Ortiz.
            'coordinates' => [[-6.7620, -79.8420], [-6.7620, -79.8410], [-6.7630, -79.8410], [-6.7630, -79.8420]],
            'description' => fake()->sentence(),
            'status' => Zone::STATUS_ACTIVE,
        ];
    }
}
