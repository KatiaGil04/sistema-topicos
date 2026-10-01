<?php

namespace Database\Seeders;

use App\Models\Color;
use Illuminate\Database\Seeder;

class ColorSeeder extends Seeder
{
    public function run(): void
    {
        $colors = [
            ['name' => 'Gris', 'rgb_code' => '#808080', 'description' => 'Color gris metálico'],
            ['name' => 'Blanco', 'rgb_code' => '#FFFFFF', 'description' => 'Color blanco perlado'],
        ];

        foreach ($colors as $color) {
            Color::firstOrCreate(['name' => $color['name']], $color);
        }
    }
}
