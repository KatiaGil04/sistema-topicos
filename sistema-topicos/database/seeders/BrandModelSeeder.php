<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\BrandModel;
use Illuminate\Database\Seeder;

class BrandModelSeeder extends Seeder
{
    public function run(): void
    {
        $brands = [
            'Volvo' => [
                ['name' => 'FH 460', 'code' => 'MOD-FH', 'description' => 'Camión pesado de alta tracción y capacidad'],
                ['name' => 'VM 330', 'code' => 'MOD-VM', 'description' => 'Chasis rígido para compactadoras urbanas'],
            ],
            'Mercedes Benz' => [
                ['name' => 'Axor 2628', 'code' => 'AXOR-TOY', 'description' => 'Camión volquete y compactador urbano'],
                ['name' => 'Atego 1726', 'code' => 'ATEGO-1726', 'description' => 'Unidad recolectora para zonas urbanas'],
            ],
            'Hyundai' => [
                ['name' => 'HD78', 'code' => 'HYU-HD78', 'description' => 'Camión mediano de gran maniobrabilidad'],
                ['name' => 'Mighty EX8', 'code' => 'HYU-EX8', 'description' => 'Unidad de recolección para pasajes estrechos'],
            ],
            'Toyota' => [
                ['name' => 'Hilux 4x4', 'code' => 'HILUX-4X4', 'description' => 'Camioneta de supervisión e inspección'],
                ['name' => 'Dyna 300', 'code' => 'DYNA-300', 'description' => 'Camión liviano de apoyo logístico'],
            ],
        ];

        foreach ($brands as $brandName => $models) {
            $brand = Brand::where('name', $brandName)->first();
            if (! $brand) {
                continue;
            }

            foreach ($models as $m) {
                BrandModel::firstOrCreate(
                    ['code' => $m['code']],
                    [
                        'brand_id' => $brand->id,
                        'name' => $m['name'],
                        'description' => $m['description'],
                        'status' => BrandModel::STATUS_ACTIVE,
                    ]
                );
            }
        }
    }
}
