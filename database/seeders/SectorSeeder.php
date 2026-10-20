
<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Sector;
use Illuminate\Database\Seeder;

class SectorSeeder extends Seeder
{
    public function run(): void
    {
        $sectorsByDistrict = [
            'José Leonardo Ortiz' => ['Moshoqueque', 'Urrunaga', 'Atusparia', 'Villa Hermosa', 'Casco Urbano Central'],
            'Chiclayo' => ['Centro Histórico', 'Santa Victoria', 'Federico Villarreal'],
            'La Victoria' => ['Cercado La Victoria'],
        ];

        foreach ($sectorsByDistrict as $districtName => $sectors) {
            $district = District::where('name', $districtName)->where('province', 'Chiclayo')->first();

            if (! $district) {
                // Si DistrictSeeder no se ejecutó antes, se omite sin error.
                continue;
            }

            foreach ($sectors as $name) {
                Sector::firstOrCreate(['district_id' => $district->id, 'name' => $name]);
            }
        }
    }
}
