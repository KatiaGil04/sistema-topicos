<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 1;

    public const STATUS_INACTIVE = 0;

    protected $fillable = [
        'date',
        'name',
        'status',
        'is_official',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'status' => 'integer',
            'is_official' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeForYear(Builder $query, int $year): Builder
    {
        return $query->whereYear('date', $year);
    }

    public function scopeBetweenDates(Builder $query, string $startDate, string $endDate): Builder
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function statusLabel(): string
    {
        return $this->isActive() ? 'Activo' : 'Inactivo';
    }

    public function dayName(): string
    {
        return mb_strtolower($this->date->locale('es')->isoFormat('dddd'));
    }

    /**
     * Devuelve el listado de feriados oficiales de Perú para un año dado.
     *
     * @return array<int, array{date: string, name: string}>
     */
    public static function getPeruvianHolidaysForYear(int $year): array
    {
        $easterTimestamp = easter_date($year);
        $easter = Carbon::createFromTimestamp($easterTimestamp, 'America/Lima');

        $juevesSanto = $easter->copy()->subDays(3)->format('Y-m-d');
        $viernesSanto = $easter->copy()->subDays(2)->format('Y-m-d');

        return [
            ['date' => "{$year}-01-01", 'name' => 'Año Nuevo'],
            ['date' => $juevesSanto, 'name' => 'Jueves Santo'],
            ['date' => $viernesSanto, 'name' => 'Viernes Santo'],
            ['date' => "{$year}-05-01", 'name' => 'Día del Trabajo'],
            ['date' => "{$year}-06-07", 'name' => 'Batalla de Arica y Día de la Bandera'],
            ['date' => "{$year}-06-29", 'name' => 'San Pedro y San Pablo'],
            ['date' => "{$year}-07-23", 'name' => 'Día de la Fuerza Aérea del Perú'],
            ['date' => "{$year}-07-28", 'name' => 'Fiestas Patrias'],
            ['date' => "{$year}-07-29", 'name' => 'Fiestas Patrias'],
            ['date' => "{$year}-08-06", 'name' => 'Batalla de Junín'],
            ['date' => "{$year}-08-30", 'name' => 'Santa Rosa de Lima'],
            ['date' => "{$year}-10-08", 'name' => 'Combate de Angamos'],
            ['date' => "{$year}-11-01", 'name' => 'Día de Todos los Santos'],
            ['date' => "{$year}-12-08", 'name' => 'Inmaculada Concepción'],
            ['date' => "{$year}-12-09", 'name' => 'Batalla de Ayacucho'],
            ['date' => "{$year}-12-25", 'name' => 'Navidad'],
        ];
    }
}
