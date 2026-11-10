<?php

namespace Database\Seeders;

use App\Models\Sector;
use App\Models\Zone;
use Illuminate\Database\Seeder;

class ZoneSeeder extends Seeder
{
    public function run(): void
    {
        $zones = [
            [
                'sector' => 'Moshoqueque',
                'name' => 'Zona Mercado Moshoqueque',
                'coordinates' => [[-6.7598, -79.8452], [-6.7596, -79.8421], [-6.7621, -79.8414], [-6.7630, -79.8440], [-6.7615, -79.8457]],
                'description' => 'Perímetro del mercado mayorista y calles comerciales aledañas.',
            ],
            [
                'sector' => 'Urrunaga',
                'name' => 'Zona Urrunaga Norte',
                'coordinates' => [[-6.7545, -79.8398], [-6.7542, -79.8366], [-6.7570, -79.8362], [-6.7574, -79.8395]],
                'description' => 'Cuadrante residencial norte de la Urb. Urrunaga.',
            ],
            [
                'sector' => 'Atusparia',
                'name' => 'Zona Sur - Atusparia',
                'coordinates' => [[-6.7640, -79.8380], [-6.7638, -79.8345], [-6.7668, -79.8342], [-6.7670, -79.8378]],
                'description' => 'Sector sur colindante con Av. Chiclayo y Urb. Atusparia.',
            ],
            [
                'sector' => 'Villa Hermosa',
                'name' => 'Zona Villa Hermosa',
                'coordinates' => [[-6.7510, -79.8480], [-6.7508, -79.8440], [-6.7540, -79.8438], [-6.7542, -79.8478]],
                'description' => 'Eje Av. El Dorado y bloques de Villa Hermosa.',
            ],
            [
                'sector' => 'Casco Urbano Central',
                'name' => 'Zona Casco Urbano Central',
                'coordinates' => [[-6.7575, -79.8415], [-6.7572, -79.8385], [-6.7600, -79.8382], [-6.7602, -79.8412]],
                'description' => 'Parque principal de JLO, Av. Sáenz Peña y Av. México.',
            ],
            [
                'sector' => 'Santa Victoria',
                'name' => 'Zona Santa Victoria',
                'coordinates' => [[-6.7780, -79.8420], [-6.7778, -79.8380], [-6.7815, -79.8378], [-6.7818, -79.8418]],
                'description' => 'Zona residencial y comercial de Urb. Santa Victoria.',
            ],
        ];

        foreach ($zones as $data) {
            $sector = Sector::where('name', $data['sector'])->first();

            if (! $sector) {
                // Si SectorSeeder no se ejecutó antes, se omite sin error.
                continue;
            }

            Zone::firstOrCreate(['name' => $data['name']], [
                'sector_id' => $sector->id,
                'coordinates' => $data['coordinates'],
                'description' => $data['description'],
            ]);
        }
    }
}
