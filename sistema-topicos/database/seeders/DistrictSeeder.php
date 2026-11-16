<?php

namespace Database\Seeders;

use App\Models\District;
use Illuminate\Database\Seeder;

class DistrictSeeder extends Seeder
{
    public function run(): void
    {
        $districts = [
            'Cayaltí', 'Chiclayo', 'Chongoyape', 'Eten', 'Eten Puerto', 'José Leonardo Ortiz', 'La Victoria',
            'Lagunas', 'Monsefú', 'Nueva Arica', 'Oyotún', 'Pátapo', 'Picsi', 'Pimentel', 'Pomalca', 'Pucalá',
            'Reque', 'Santa Rosa', 'Saña', 'Tumán',
        ];

        foreach ($districts as $name) {
            District::firstOrCreate(
                ['name' => $name, 'province' => 'Chiclayo'],
                ['department' => 'Lambayeque'],
            );
        }
    }
}
