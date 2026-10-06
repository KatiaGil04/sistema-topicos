<?php

namespace Database\Seeders;

use App\Models\PersonnelType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PersonnelTypeSeeder extends Seeder
{
    public function run(): void
    {
        $personnelTypes = [
            ['name' => 'Administrador', 'description' => 'Descripción de administrador', 'status' => 1],
            ['name' => 'Conductor', 'description' => 'Descripción de conductor', 'status' => 1],
            ['name' => 'Barrendero', 'description' => 'Descripción de barrendero', 'status' => 1],
        ];

        foreach ($personnelTypes as $type) {
            PersonnelType::firstOrCreate(['name' => $type['name']], $type);
        }
    }
}
