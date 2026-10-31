<?php

namespace Database\Factories;

use App\Models\Personnel;
use App\Models\PersonnelGroup;
use App\Models\Shift;
use App\Models\Vehicle;
use App\Models\Zone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory para el esquema unificado de grupos de personal
 * (shift_id/zone_id/vehicle_id, assistant1_id/assistant2_id, work_days, status).
 *
 * No existe VehicleFactory, así que el vehículo debe pasarse explícitamente
 * o existir previamente en la base de datos.
 *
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
            'name' => 'Grupo '.fake()->unique()->word(),
            'shift_id' => fn () => Shift::query()->value('id') ?? Shift::factory(),
            'zone_id' => Zone::factory(),
            'vehicle_id' => fn () => Vehicle::query()->value('id'),
            'driver_id' => Personnel::factory(),
            'assistant1_id' => Personnel::factory(),
            'assistant2_id' => null,
            'work_days' => ['lunes', 'miercoles', 'viernes'],
            'status' => PersonnelGroup::STATUS_ACTIVE,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => PersonnelGroup::STATUS_INACTIVE]);
    }
}
