<?php

namespace Database\Seeders;

use App\Models\PersonnelType;
use Illuminate\Database\Seeder;

class PersonnelTypeSeeder extends Seeder
{
    public function run(): void
    {
        $personnelTypes = [
            ['name' => 'Administrador', 'description' => 'Descripción de administrador', 'status' => 1],
            ['name' => PersonnelType::DRIVER_NAME, 'description' => 'Descripción de conductor', 'status' => 1, 'is_protected' => true],
            ['name' => 'Ayudante', 'description' => 'Descripción de ayudante', 'status' => 1, 'is_protected' => true],
            ['name' => 'Barrendero', 'description' => 'Descripción de barrendero', 'status' => 1],
        ];

        foreach ($personnelTypes as $type) {
            // Los tipos protegidos solo se pueden modificar desde base de datos (columna is_protected).
            PersonnelType::updateOrCreate(['name' => $type['name']], $type);
        }
    }
}
