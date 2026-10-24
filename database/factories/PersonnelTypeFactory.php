<?php

namespace Database\Factories;

use App\Models\PersonnelType;
use Illuminate\Database\Eloquent\Factories\Factory;

class PersonnelTypeFactory extends Factory
{
    protected $model = PersonnelType::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->word(),
        ];
    }
}
