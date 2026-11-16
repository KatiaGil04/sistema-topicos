<?php

namespace Database\Seeders;

use App\Models\VehicleType;
use Illuminate\Database\Seeder;

class VehicleTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['name' => 'Compactadora', 'description' => 'Camión recolector con sistema de compactación de residuos'],
            ['name' => 'Volquete', 'description' => 'Vehículo de carga para transporte de residuos y desmonte'],
            ['name' => 'Cargador frontal', 'description' => 'Maquinaria para carga y remoción de residuos'],
        ];

        foreach ($types as $type) {
            VehicleType::firstOrCreate(['name' => $type['name']], $type);
        }
    }
}
