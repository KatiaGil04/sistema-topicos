<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\BrandModel;
use App\Models\Vehicle;
use App\Models\VehicleColor;
use App\Models\VehicleType;
use Illuminate\Database\Seeder;

class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        $compactorType = VehicleType::where('name', 'Compactadora')->first() ?? VehicleType::first();
        $volqueteType = VehicleType::where('name', 'Volquete')->first() ?? $compactorType;

        $whiteColor = VehicleColor::where('name', 'Blanco')->first() ?? VehicleColor::first();
        $yellowColor = VehicleColor::where('name', 'Amarillo')->first() ?? $whiteColor;

        $vehicles = [
            [
                'code' => 'VEH-001',
                'name' => 'Compactadora 01',
                'plate' => 'CLO-001',
                'brand_name' => 'Volvo',
                'model_code' => 'MOD-VM',
                'type_id' => $compactorType?->id,
                'color_id' => $whiteColor?->id,
                'year' => 2022,
                'load_capacity' => 12.00,
                'fuel_capacity_l' => 150,
                'compaction_capacity_tn' => 9.5,
                'occupant_capacity' => 3,
                'status' => Vehicle::STATUS_ACTIVE,
                'description' => 'Unidad compactadora principal asignada a zona comercial.',
            ],
            [
                'code' => 'VEH-002',
                'name' => 'Volquete 02',
                'plate' => 'CLO-002',
                'brand_name' => 'Mercedes Benz',
                'model_code' => 'AXOR-TOY',
                'type_id' => $volqueteType?->id,
                'color_id' => $whiteColor?->id,
                'year' => 2021,
                'load_capacity' => 15.00,
                'fuel_capacity_l' => 180,
                'compaction_capacity_tn' => 0.0,
                'occupant_capacity' => 3,
                'status' => Vehicle::STATUS_ACTIVE,
                'description' => 'Camión volquete para desmonte y recolección pesada.',
            ],
            [
                'code' => 'VEH-003',
                'name' => 'Compactadora 03',
                'plate' => 'CLO-003',
                'brand_name' => 'Hyundai',
                'model_code' => 'HYU-HD78',
                'type_id' => $compactorType?->id,
                'color_id' => $yellowColor?->id,
                'year' => 2023,
                'load_capacity' => 10.50,
                'fuel_capacity_l' => 120,
                'compaction_capacity_tn' => 8.0,
                'occupant_capacity' => 3,
                'status' => Vehicle::STATUS_ACTIVE,
                'description' => 'Unidad compactadora moderna para turno noche.',
            ],
            [
                'code' => 'VEH-004',
                'name' => 'Compactadora 04',
                'plate' => 'CLO-004',
                'brand_name' => 'Toyota',
                'model_code' => 'DYNA-300',
                'type_id' => $compactorType?->id,
                'color_id' => $whiteColor?->id,
                'year' => 2024,
                'load_capacity' => 8.00,
                'fuel_capacity_l' => 100,
                'compaction_capacity_tn' => 6.5,
                'occupant_capacity' => 3,
                'status' => Vehicle::STATUS_ACTIVE,
                'description' => 'Unidad compactadora de respaldo rápido.',
            ],
        ];

        foreach ($vehicles as $data) {
            $brand = Brand::where('name', $data['brand_name'])->first();
            $model = BrandModel::where('code', $data['model_code'])->first()
                ?? BrandModel::where('brand_id', $brand?->id)->first();

            Vehicle::updateOrCreate(
                ['code' => $data['code']],
                [
                    'name' => $data['name'],
                    'plate' => $data['plate'],
                    'brand_id' => $brand?->id,
                    'model_id' => $model?->id,
                    'type_id' => $data['type_id'],
                    'color_id' => $data['color_id'],
                    'year' => $data['year'],
                    'load_capacity' => $data['load_capacity'],
                    'fuel_capacity_l' => $data['fuel_capacity_l'],
                    'compaction_capacity_tn' => $data['compaction_capacity_tn'],
                    'occupant_capacity' => $data['occupant_capacity'],
                    'status' => $data['status'],
                    'description' => $data['description'],
                ]
            );
        }
    }
}
