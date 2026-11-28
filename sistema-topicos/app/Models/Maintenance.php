<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Maintenance extends Model
{
    protected $fillable = ['name', 'start_date', 'end_date'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(MaintenanceSchedule::class);
    }

    public function datesFor(int $dayOfWeek): array
    {
        return self::datesBetween($this->start_date, $this->end_date, $dayOfWeek);
    }

    public static function datesBetween($start, $end, int $dayOfWeek): array
    {
        $dates = [];
        $date = Carbon::parse($start);
        $end = Carbon::parse($end);

        while ($date->lte($end)) {
            if ($date->dayOfWeekIso === $dayOfWeek) {
                $dates[] = $date->format('Y-m-d');
            }
            $date->addDay();
        }

        return $dates;
    }
}
