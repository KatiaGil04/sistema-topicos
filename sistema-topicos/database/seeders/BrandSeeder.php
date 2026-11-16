<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
    public function run(): void
    {
        $brands = [
            ['name' => 'Mercedes Benz', 'description' => 'Marca alemana de vehículos de alta calidad'],
            ['name' => 'Volvo', 'description' => 'Marca sueca especializada en vehículos pesados'],
            ['name' => 'Hyundai', 'description' => 'Marca coreana de vehículos comerciales'],
            ['name' => 'Toyota', 'description' => 'Marca japonesa reconocida mundialmente'],
        ];

        foreach ($brands as $brand) {
            Brand::firstOrCreate(['name' => $brand['name']], $brand);
        }
    }
}
