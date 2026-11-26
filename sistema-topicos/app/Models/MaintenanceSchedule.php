<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenanceSchedule extends Model
{
    public const TYPES = [
        'preventivo' => 'Preventivo',
        'limpieza' => 'Limpieza',
        'reparacion' => 'Reparación',
    ];

    public const DAYS = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];

    protected $fillable = [
        'maintenance_id',
        'vehicle_id',
        'personnel_id',
        'type',
        'day_of_week',
        'start_time',
        'end_time',
    ];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
        ];
    }

    public function maintenance(): BelongsTo
    {
        return $this->belongsTo(Maintenance::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'personnel_id');
    }

    public function days(): HasMany
    {
        return $this->hasMany(MaintenanceDay::class)->orderBy('date');
    }

    public function dayName(): string
    {
        return self::DAYS[$this->day_of_week];
    }

    public function typeName(): string
    {
        return self::TYPES[$this->type];
    }

    public function generateDays(): void
    {
        $dates = $this->maintenance->datesFor($this->day_of_week);

        foreach ($this->days()->get() as $day) {
            if (! in_array($day->date->format('Y-m-d'), $dates)) {
                $day->deleteWithImage();
            }
        }

        foreach ($dates as $date) {
            if (! $this->days()->whereDate('date', $date)->exists()) {
                $this->days()->create(['date' => $date]);
            }
        }
    }

    public function deleteWithDays(): void
    {
        foreach ($this->days()->get() as $day) {
            $day->deleteWithImage();
        }

        $this->delete();
    }
}
