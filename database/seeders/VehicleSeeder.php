<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\VehicleColor;
use App\Models\Vehicle;
use App\Models\BrandModel;
use App\Models\VehicleType;
use Illuminate\Database\Seeder;

class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        $type = VehicleType::where('name', 'Volquete')->first();
        $brand = Brand::where('name', 'Toyota')->first();
        $model = BrandModel::where('code', 'AXOR-TOY')->first() ?? BrandModel::where('brand_id', $brand?->id)->first();
        $color = VehicleColor::where('name', 'Blanco')->first();

        if (! $type || ! $brand || ! $model || ! $color) {
            // Si los catálogos base no están sembrados todavía, se omite este seeder sin error.
            return;
        }

        Vehicle::firstOrCreate(['code' => 'VEH-001'], [
            'type_id' => $type->id,
            'brand_id' => $brand->id,
            'model_id' => $model->id,
            'color_id' => $color->id,
            'name' => 'Vehículo 01',
            'plate' => 'CLO-008',
            'year' => 2020,
            'load_capacity' => 11.86,
            'fuel_capacity_l' => 120,
            'compaction_capacity_tn' => 8.5,
            'occupant_capacity' => 3,
            'description' => 'Unidad de ejemplo sembrada para pruebas.',
        ]);
    }
}
