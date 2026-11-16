<?php

namespace App;

use Illuminate\Support\Carbon;

class PeruHolidayCalendar
{
    /**
     * Feriados nacionales recurrentes publicados por el Estado peruano.
     * https://www.gob.pe/feriados
     *
     * @return array<string, string>
     */
    public function forYear(int $year): array
    {
        $fixed = [
            '01-01' => 'Año Nuevo',
            '05-01' => 'Día del Trabajo',
            '06-07' => 'Batalla de Arica y Día de la Bandera',
            '06-29' => 'San Pedro y San Pablo',
            '07-23' => 'Día de la Fuerza Aérea del Perú',
            '07-28' => 'Fiestas Patrias',
            '07-29' => 'Fiestas Patrias',
            '08-06' => 'Batalla de Junín',
            '08-30' => 'Santa Rosa de Lima',
            '10-08' => 'Combate de Angamos',
            '11-01' => 'Día de Todos los Santos',
            '12-08' => 'Inmaculada Concepción',
            '12-09' => 'Batalla de Ayacucho',
            '12-25' => 'Navidad',
        ];

        $holidays = [];
        foreach ($fixed as $monthDay => $description) {
            $holidays["{$year}-{$monthDay}"] = $description;
        }

        $easter = Carbon::createMidnightDate($year, 3, 21)->addDays(easter_days($year));
        $holidays[$easter->copy()->subDays(3)->toDateString()] = 'Jueves Santo';
        $holidays[$easter->copy()->subDays(2)->toDateString()] = 'Viernes Santo';

        ksort($holidays);

        return $holidays;
    }
}
