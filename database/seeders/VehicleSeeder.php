<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Color;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use App\Models\VehicleType;
use Illuminate\Database\Seeder;

class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        $type = VehicleType::where('name', 'Volquete')->first();
        $brand = Brand::where('name', 'Toyota')->first();
        $model = VehicleModel::where('code', 'AXOR-TOY')->first() ?? VehicleModel::where('brand_id', $brand?->id)->first();
        $color = Color::where('name', 'Blanco')->first();

        if (! $type || ! $brand || ! $model || ! $color) {
            // Si los catálogos base no están sembrados todavía, se omite este seeder sin error.
            return;
        }

        Vehicle::firstOrCreate(['code' => 'VEH-001'], [
            'vehicle_type_id' => $type->id,
            'brand_id' => $brand->id,
            'vehicle_model_id' => $model->id,
            'color_id' => $color->id,
            'name' => 'Vehículo 01',
            'plate' => 'CLO-008',
            'year' => 2020,
            'cargo_capacity_tn' => 11.86,
            'fuel_capacity_l' => 120,
            'compaction_capacity_tn' => 8.5,
            'passenger_capacity' => 3,
            'description' => 'Unidad de ejemplo sembrada para pruebas.',
        ]);
    }
}
