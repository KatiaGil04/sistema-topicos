<?php

namespace Database\Factories;

use App\Models\Personnel;
use App\Models\PersonnelType;
use Illuminate\Database\Eloquent\Factories\Factory;

class PersonnelFactory extends Factory
{
    protected $model = Personnel::class;

    public function definition(): array
    {
        // Aseguramos buscar o crear tipos de personal para que no falle el test si la BD está limpia
        $adminTypeId = PersonnelType::where('name', 'Administrador')->value('id') 
            ?? PersonnelType::first()?->id 
            ?? PersonnelType::factory()->create(['name' => 'Administrador'])->id;

        return [
            'dni' => $this->faker->unique()->numerify('########'),
            'personnel_type_id' => $adminTypeId,
            'first_name' => $this->faker->firstName(),
            'last_name' => $this->faker->lastName(),
            'birth_date' => '1990-05-12',
            'phone' => $this->faker->numerify('9########'),
            'email' => $this->faker->unique()->safeEmail(),
            'password' => '123456', // Se encarga el cast del modelo
            'address' => $this->faker->address(),
            'status' => Personnel::STATUS_ACTIVE,
        ];
    }

    // Estado específico para replicar exactamente a Juan Carlos de tu Seeder si lo necesitas
    public function juanCarlos(): static
    {
        $adminTypeId = PersonnelType::where('name', 'Administrador')->value('id') 
            ?? PersonnelType::first()?->id;

        return $this->state(fn (array $attributes) => [
            'dni' => '12345678',
            'personnel_type_id' => $adminTypeId,
            'first_name' => 'Juan Carlos',
            'last_name' => 'Pérez Soto',
            'birth_date' => '1990-05-12',
            'phone' => '987654321',
            'email' => 'juan.perez@example.com',
            'password' => '123456',
            'address' => 'Av. Los Próceres 123',
            'status' => Personnel::STATUS_ACTIVE,
        ]);
    }
}