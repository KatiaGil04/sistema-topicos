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
        // Cuadrado de ~110 m de lado en José Leonardo Ortiz, desplazado en cada zona
        // para que las zonas de prueba no se superpongan entre sí.
        $lng = -79.8420 + fake()->unique()->numberBetween(0, 999) * 0.002;

        return [
            'sector_id' => Sector::factory(),
            'name' => 'Zona '.fake()->unique()->word(),
            'coordinates' => [[-6.7620, $lng], [-6.7620, $lng + 0.001], [-6.7630, $lng + 0.001], [-6.7630, $lng]],
            'description' => fake()->sentence(),
            'status' => Zone::STATUS_ACTIVE,
        ];
    }
}
