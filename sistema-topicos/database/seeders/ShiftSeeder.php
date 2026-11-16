<?php

namespace Database\Seeders;

use App\Models\Shift;
use Illuminate\Database\Seeder;

class ShiftSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $shifts = [
            [
                'name' => 'Turno Mañana',
                'start_time' => '06:00:00',
                'end_time' => '14:00:00',
                'status' => Shift::STATUS_ACTIVE,
            ],
            [
                'name' => 'Turno Tarde',
                'start_time' => '14:00:00',
                'end_time' => '22:00:00',
                'status' => Shift::STATUS_ACTIVE,
            ],
            [
                'name' => 'Turno Noche',
                'start_time' => '22:00:00',
                'end_time' => '06:00:00',
                'status' => Shift::STATUS_ACTIVE,
            ],
        ];

        foreach ($shifts as $shift) {
            Shift::firstOrCreate(['name' => $shift['name']], $shift);
        }
    }
}
