<?php

namespace Database\Factories;

use App\Models\Personnel;
use App\Models\PersonnelGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PersonnelGroup>
 */
class PersonnelGroupFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'zone' => fake()->city(),
            'shift' => 'Mañana',
            'route_name' => fake()->streetName(),
            'vehicle' => 'Camión de prueba',
            'driver_id' => Personnel::factory(),
            'assistant_one_id' => Personnel::factory(),
            'assistant_two_id' => null,
            'weekdays' => [1, 3, 5],
            'is_active' => true,
        ];
    }
}
