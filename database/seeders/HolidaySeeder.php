<?php

namespace Database\Seeders;

use App\Models\Holiday;
use Illuminate\Database\Seeder;

class HolidaySeeder extends Seeder
{
    public function run(): void
    {
        $years = [2026, 2027];

        foreach ($years as $year) {
            $holidays = Holiday::getPeruvianHolidaysForYear($year);
            foreach ($holidays as $h) {
                Holiday::updateOrCreate(
                    ['date' => $h['date']],
                    [
                        'name' => $h['name'],
                        'status' => Holiday::STATUS_ACTIVE,
                        'is_official' => true,
                    ]
                );
            }
        }
    }
}
