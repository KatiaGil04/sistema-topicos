<?php

namespace Database\Factories;

use App\Models\Shift;
use Illuminate\Database\Eloquent\Factories\Factory;

class ShiftFactory extends Factory
{
    protected $model = Shift::class;

    public function definition(): array
    {
        // Por defecto retorna el Turno Mañana
        return [
            'name' => 'Turno Mañana',
            'start_time' => '06:00:00',
            'end_time' => '14:00:00',
            'status' => Shift::STATUS_ACTIVE,
        ];
    }

    public function manana(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Turno Mañana',
            'start_time' => '06:00:00',
            'end_time' => '14:00:00',
        ]);
    }

    public function tarde(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Turno Tarde',
            'start_time' => '14:00:00',
            'end_time' => '22:00:00',
        ]);
    }

    public function noche(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Turno Noche',
            'start_time' => '22:00:00',
            'end_time' => '06:00:00',
        ]);
    }
}
