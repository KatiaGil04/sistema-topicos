<?php

namespace Database\Seeders;

use App\Models\Holiday;
use App\PeruHolidayCalendar;
use Illuminate\Database\Seeder;

class HolidaySeeder extends Seeder
{
    public function run(PeruHolidayCalendar $calendar): void
    {
        $years = [2026, 2027];

        foreach ($years as $year) {
            foreach ($calendar->forYear($year) as $date => $description) {
                Holiday::updateOrCreate(
                    ['date' => $date],
                    [
                        'description' => $description,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
