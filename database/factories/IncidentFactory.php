<?php

namespace Database\Factories;

use App\Models\Incident;
use App\Models\IncidentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Incident>
 */
class IncidentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'incident_type_id' => IncidentType::factory(),
            'urgency' => fake()->randomElement(['baja', 'media', 'alta', 'critica']),
            'status' => fake()->randomElement(['abierta', 'en_atencion', 'resuelta', 'cerrada']),
            'zone' => fake()->randomElement(['Zona Norte - Sector 1', 'Zona Sur - Sector 4', 'Centro Histórico', 'Zona Este']),
            'vehicle' => fake()->randomElement(['Camión Compactador #04', 'Camión Compactador #07', 'Vehículo Auxiliar #02']),
            'description' => fake()->paragraph(),
            'reported_at' => fake()->dateTimeBetween('-1 month', 'now'),
        ];
    }
}
