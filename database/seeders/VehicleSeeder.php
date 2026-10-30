<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\BrandModel;
use App\Models\Vehicle;
use App\Models\VehicleColor;
use App\Models\VehicleType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        $vehicles = [
            [
                'code' => 'VEH-001', 'name' => 'Camión Compactador MDJLO #04', 'plate' => 'EAG-402',
                'type' => 'Compactadora', 'brand' => 'Mercedes Benz', 'model' => 'Axor', 'model_code' => 'MB-AXOR',
                'color' => 'Blanco', 'rgb_code' => '#FFFFFF', 'year' => 2020,
                'load_capacity' => 11.86, 'fuel_capacity_l' => 120, 'compaction_capacity_tn' => 8.5,
                'occupant_capacity' => 3,
            ],
            [
                'code' => 'VEH-002', 'name' => 'Camión Compactador MDJLO #07', 'plate' => 'EAG-510',
                'type' => 'Compactadora', 'brand' => 'Volvo', 'model' => 'FMX', 'model_code' => 'VOL-FMX',
                'color' => 'Gris', 'rgb_code' => '#808080', 'year' => 2021,
                'load_capacity' => 12, 'fuel_capacity_l' => 150, 'compaction_capacity_tn' => 9,
                'occupant_capacity' => 3,
            ],
            [
                'code' => 'VEH-003', 'name' => 'Camión Auxiliar MDJLO #02', 'plate' => 'EAG-112',
                'type' => 'Volquete', 'brand' => 'Toyota', 'model' => 'Dyna', 'model_code' => 'TOY-DYNA',
                'color' => 'Blanco', 'rgb_code' => '#FFFFFF', 'year' => 2019,
                'load_capacity' => 5, 'fuel_capacity_l' => 90, 'compaction_capacity_tn' => 0,
                'occupant_capacity' => 3,
            ],
        ];

        DB::transaction(function () use ($vehicles): void {
            foreach ($vehicles as $vehicle) {
                $type = VehicleType::firstOrCreate(['name' => $vehicle['type']]);
                $brand = Brand::firstOrCreate(['name' => $vehicle['brand']]);
                $model = BrandModel::firstOrCreate(
                    ['code' => $vehicle['model_code']],
                    ['brand_id' => $brand->id, 'name' => $vehicle['model']],
                );
                $color = VehicleColor::firstOrCreate(
                    ['name' => $vehicle['color']],
                    ['rgb_code' => $vehicle['rgb_code']],
                );

                Vehicle::firstOrCreate(['code' => $vehicle['code']], [
                    'type_id' => $type->id,
                    'brand_id' => $brand->id,
                    'model_id' => $model->id,
                    'color_id' => $color->id,
                    'name' => $vehicle['name'],
                    'plate' => $vehicle['plate'],
                    'year' => $vehicle['year'],
                    'load_capacity' => $vehicle['load_capacity'],
                    'fuel_capacity_l' => $vehicle['fuel_capacity_l'],
                    'compaction_capacity_tn' => $vehicle['compaction_capacity_tn'],
                    'occupant_capacity' => $vehicle['occupant_capacity'],
                    'description' => 'Unidad de ejemplo para la programación de recorridos.',
                    'status' => Vehicle::STATUS_ACTIVE,
                ]);
            }
        });
    }
}
