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
            'zone' => fake()->randomElement(['Sector Moshoqueque - JLO', 'Urb. Urrunaga - JLO', 'Sector Atusparia - JLO', 'Av. Chiclayo - Colectora', 'Sector Villa Hermosa - JLO', 'Av. México / Saenz Peña']),
            'vehicle' => fake()->randomElement(['Camión Compactador MDJLO #04', 'Camión Compactador MDJLO #07', 'Camión Auxiliar MDJLO #02', 'Camión Compactador MDJLO #09']),
            'description' => fake()->paragraph(),
            'reported_at' => fake()->dateTimeBetween('-1 month', 'now'),
        ];
    }
}
