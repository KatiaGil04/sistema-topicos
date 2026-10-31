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
                'description' => 'Perímetro del mercado y calles comerciales aledañas.',
            ],
            [
                'sector' => 'Urrunaga',
                'name' => 'Zona Urrunaga Norte',
                'coordinates' => [[-6.7545, -79.8398], [-6.7542, -79.8366], [-6.7570, -79.8362], [-6.7574, -79.8395]],
                'description' => null,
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
