<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PersonnelGroup extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 1;

    public const STATUS_INACTIVE = 0;

    protected $fillable = [
        'name',
        'shift_id',
        'zone_id',
        'vehicle_id',
        'driver_id',
        'assistant1_id',
        'assistant2_id',
        'work_days',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'work_days' => 'array',
            'status' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function statusLabel(): string
    {
        return $this->isActive() ? 'Activo' : 'Inactivo';
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'driver_id');
    }

    public function assistant1(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'assistant1_id');
    }

    public function assistant2(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'assistant2_id');
    }

    public function assistantsText(): string
    {
        $assistants = [];
        if ($this->assistant1) {
            $assistants[] = $this->assistant1->first_name.' '.$this->assistant1->last_name;
        }
        if ($this->assistant2) {
            $assistants[] = $this->assistant2->first_name.' '.$this->assistant2->last_name;
        }

        return implode(', ', $assistants);
    }

    public function operations(): HasMany
    {
        return $this->hasMany(Operation::class);
    }

    /**
     * Días de trabajo como números (0 = domingo ... 6 = sábado), que es el formato
     * que usan la página de Programaciones y ScheduleAvailability.
     *
     * @return list<int>
     */
    public function weekdayNumbers(): array
    {
        $map = ['domingo' => 0, 'lunes' => 1, 'martes' => 2, 'miercoles' => 3, 'jueves' => 4, 'viernes' => 5, 'sabado' => 6];

        $numbers = collect($this->work_days ?? [])
            ->map(fn ($day) => is_numeric($day)
                ? (int) $day
                : ($map[strtr(mb_strtolower(trim((string) $day)), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u'])] ?? null))
            ->filter(fn ($day) => $day !== null)
            ->unique()
            ->sort()
            ->values()
            ->all();

        return $numbers;
    }

    /**
     * Plantilla del grupo en el formato que espera el módulo de Programaciones
     * (zona, turno y vehículo por nombre/código, ayudantes como assistant_one/two).
     */
    public function toScheduleTemplate(): object
    {
        $this->loadMissing(['zone', 'shift', 'vehicle']);

        return (object) [
            'id' => $this->id,
            'name' => $this->name,
            'zone' => $this->zone?->name,
            'shift' => $this->shift?->name,
            'vehicle' => $this->vehicle?->code,
            'route_name' => $this->name,
            'weekdays' => $this->weekdayNumbers(),
            'driver_id' => $this->driver_id,
            'assistant_one_id' => $this->assistant1_id,
            'assistant_two_id' => $this->assistant2_id,
            'is_active' => $this->isActive(),
        ];
    }
}
