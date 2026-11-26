<?php

namespace App\Models;

use Database\Factories\OperationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Operation extends Model
{
    /** @use HasFactory<OperationFactory> */
    use HasFactory;

    public const STATUS_SCHEDULED = 'PROGRAMADA';

    public const STATUS_RESCHEDULED = 'REPROGRAMADO';

    public const STATUS_IN_PROGRESS = 'EN_RECORRIDO';

    public const STATUS_FINISHED = 'FINALIZADA';

    public const STATUS_CANCELLED = 'CANCELADA';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'schedule_id',
        'personnel_group_id',
        'code',
        'date',
        'shift',
        'shift_id',
        'zone',
        'zone_id',
        'route_name',
        'vehicle',
        'vehicle_id',
        'driver_id',
        'assistant_one_id',
        'assistant_two_id',
        'vehicle_status',
        'status',
        'scheduled_start_time',
        'scheduled_end_time',
        'real_start_time',
        'real_end_time',
        'compacted_count',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'real_start_time' => 'datetime',
            'real_end_time' => 'datetime',
            'compacted_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function ($operation) {
            if (empty($operation->code)) {
                $operation->code = static::nextCode();
            }
            if (empty($operation->date)) {
                $operation->date = today();
            }
        });
    }

    /**
     * Siguiente código OP-AAAA-NNNN libre. Antes se usaba solo max(id) + 1 y chocaba con códigos
     * ya usados (seeders o programaciones eliminadas), lo que rompía la programación masiva/individual.
     */
    public static function nextCode(): string
    {
        $prefix = 'OP-'.now()->format('Y').'-';
        $lastCode = static::where('code', 'like', $prefix.'%')->orderByDesc('code')->value('code');
        $next = max(
            $lastCode ? ((int) substr($lastCode, strlen($prefix))) + 1 : 1,
            (static::max('id') ?? 0) + 1,
        );

        while (static::where('code', sprintf('%s%04d', $prefix, $next))->exists()) {
            $next++;
        }

        return sprintf('%s%04d', $prefix, $next);
    }

    public function personnelGroup(): BelongsTo
    {
        return $this->belongsTo(PersonnelGroup::class);
    }

    /**
     * Tripulación asignada desde la página de Programaciones (columnas de la
     * migración 2026_10_24_120501). También se registra en operation_crews.
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'driver_id');
    }

    public function assistantOne(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'assistant_one_id');
    }

    public function assistantTwo(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'assistant_two_id');
    }

    /**
     * Bitácora de la página de Programaciones (creada, modificada, reprogramada, finalizada).
     */
    public function scheduleChanges(): HasMany
    {
        return $this->hasMany(ScheduleChange::class)->latest();
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function shiftModel(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    public function zoneModel(): BelongsTo
    {
        return $this->belongsTo(Zone::class, 'zone_id');
    }

    public function vehicleModel(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    /**
     * Integrantes de la tripulación asignados.
     */
    public function crews(): HasMany
    {
        return $this->hasMany(OperationCrew::class);
    }

    /**
     * Integrantes activos actualmente.
     */
    public function activeCrews(): HasMany
    {
        return $this->hasMany(OperationCrew::class)->where('is_active', true);
    }

    public function driverCrew(): ?OperationCrew
    {
        return $this->activeCrews->first(fn ($c) => str_contains(strtolower($c->role), 'conductor') || str_contains(strtolower($c->role), 'chofer'));
    }

    public function assistantCrews(): Collection
    {
        return $this->activeCrews->filter(fn ($c) => str_contains(strtolower($c->role), 'ayudante'));
    }

    public function assistantsText(): string
    {
        return $this->assistantCrews()->pluck('person_name')->implode(', ');
    }

    /**
     * Bitácora de sustituciones y reprogramaciones.
     */
    public function substitutions(): HasMany
    {
        return $this->hasMany(OperationSubstitution::class)->orderByDesc('substituted_at');
    }

    /**
     * Calificaciones de los ciudadanos (app móvil del ciudadano, Avance 09).
     */
    public function ratings(): HasMany
    {
        return $this->hasMany(ServiceRating::class);
    }

    /**
     * Puntos GPS registrados durante el recorrido.
     */
    public function gpsPoints(): HasMany
    {
        return $this->hasMany(OperationGpsPoint::class)->orderByDesc('recorded_at');
    }

    /**
     * Incidencias vinculadas directamente a esta operación.
     */
    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class)->orderByDesc('reported_at');
    }

    /**
     * Resuelve el ID del turno asociado a la operación.
     */
    public function resolveShiftId(): ?int
    {
        if ($this->shift_id) {
            return (int) $this->shift_id;
        }

        if (! empty($this->shift)) {
            $cleanShift = trim(explode('(', (string) $this->shift)[0]);
            if ($cleanShift !== '') {
                $found = Shift::where('name', $cleanShift)
                    ->orWhere('name', 'like', "%{$cleanShift}%")
                    ->value('id');

                return $found ? (int) $found : null;
            }
        }

        return null;
    }

    /**
     * Sincroniza el estado de asistencia de la tripulación con la tabla real Attendances (de Alexis)
     * filtrando por la fecha y el turno específico de la operación.
     * Si un trabajador tiene más de un turno en el mismo día (ej. Mañana y Noche), debe registrar
     * su asistencia en cada turno por separado.
     */
    public function syncCrewAttendances(): void
    {
        $opDate = $this->date?->format('Y-m-d') ?? today()->format('Y-m-d');
        $shiftId = $this->resolveShiftId();
        $crews = $this->activeCrews()->get();

        foreach ($crews as $crew) {
            $person = $crew->personnel;
            if (! $person && $crew->dni) {
                $person = Personnel::where('dni', $crew->dni)->first();
            }
            if (! $person && $crew->person_name) {
                $person = Personnel::whereRaw("CONCAT(first_name, ' ', last_name) = ?", [trim($crew->person_name)])->first();
            }

            if (! $person) {
                continue;
            }

            // Buscar la última marcación del trabajador para esta fecha y este turno específico
            $attendance = Attendance::where('personnel_id', $person->id)
                ->whereDate('date', $opDate)
                ->when($shiftId, fn ($q) => $q->where('shift_id', $shiftId))
                ->orderByDesc('time')
                ->orderByDesc('id')
                ->first();

            if ($attendance) {
                $newStatus = (int) $attendance->status === Attendance::STATUS_PRESENT ? 'asistio' : 'falto';
                if ($crew->attendance_status !== $newStatus || $crew->personnel_id !== $person->id) {
                    $crew->update([
                        'personnel_id' => $person->id,
                        'attendance_status' => $newStatus,
                    ]);
                }

                continue;
            }

            // Si no tiene asistencia en este turno, pero ya marcó en otro turno hoy o ya tiene un turno previo el mismo día,
            // debe volver a marcar asistencia para este turno (queda como faltante hasta que marque en este turno).
            $hasAttendanceInOtherShift = $shiftId && Attendance::where('personnel_id', $person->id)
                ->whereDate('date', $opDate)
                ->where('shift_id', '!=', $shiftId)
                ->exists();

            $hasEarlierOperationSameDay = OperationCrew::where('is_active', true)
                ->where('operation_id', '!=', $this->id)
                ->where(function ($q) use ($person) {
                    $q->where('personnel_id', $person->id)
                        ->orWhere('dni', $person->dni);
                })
                ->whereHas('operation', function ($q) use ($opDate) {
                    $q->whereDate('date', $opDate)
                        ->whereNotIn('status', [self::STATUS_CANCELLED])
                        ->where('scheduled_start_time', '<', $this->scheduled_start_time ?? '23:59');
                })
                ->exists();

            if ($hasAttendanceInOtherShift || $hasEarlierOperationSameDay) {
                if ($crew->attendance_status !== 'falto' || $crew->personnel_id !== $person->id) {
                    $crew->update([
                        'personnel_id' => $person->id,
                        'attendance_status' => 'falto',
                    ]);
                }
            }
        }
    }

    /**
     * Valida si la operación cumple los requisitos para INICIAR según SCRUM.
     * Regla: INICIAR solo si programación vigente y no cancelada, vehículo disponible,
     * personal vigente y sin conflictos (vacaciones), tripulación completa y con asistencia confirmada.
     *
     * @param  list<string>  $reasons
     */
    public function canStart(array &$reasons = []): bool
    {
        $reasons = [];

        if (! in_array($this->status, [self::STATUS_SCHEDULED, self::STATUS_RESCHEDULED], true)) {
            $reasons[] = "La operación ya fue iniciada, finalizada o cancelada (Estado actual: {$this->status}).";
        }

        if ($this->vehicle_status !== 'disponible') {
            $reasons[] = "El vehículo ({$this->vehicle}) no está disponible (en mantenimiento o averiado).";
        } elseif ($this->vehicle_id && $this->vehicleModel && ! $this->vehicleModel->isActive()) {
            $reasons[] = "El vehículo ({$this->vehicle}) se encuentra desactivado en el catálogo de flota.";
        }

        $activeCrews = $this->activeCrews;

        if ($activeCrews->isEmpty()) {
            $reasons[] = 'No hay tripulación asignada a esta programación.';
        } else {
            // Verificar conductor
            $hasDriver = $activeCrews->contains(fn ($c) => str_contains(strtolower($c->role), 'conductor') || str_contains(strtolower($c->role), 'chofer'));
            if (! $hasDriver) {
                $reasons[] = 'Falta asignar un conductor a la tripulación.';
            }

            $opDate = $this->date?->format('Y-m-d') ?? today()->format('Y-m-d');

            foreach ($activeCrews as $member) {
                if ($member->attendance_status !== 'asistio') {
                    $reasons[] = "El tripulante {$member->person_name} ({$member->role}) no tiene asistencia confirmada (Estado: {$member->attendance_status}).";
                }

                $person = $member->personnel ?? ($member->dni ? Personnel::where('dni', $member->dni)->first() : null);
                if ($person) {
                    if (! $person->isActive()) {
                        $reasons[] = "El tripulante {$member->person_name} se encuentra inactivo en el módulo de Personal.";
                    }
                    if ($person->isOnVacationOn($opDate)) {
                        $reasons[] = "El tripulante {$member->person_name} tiene vacaciones aprobadas vigentes en la fecha de operación.";
                    }
                }
            }
        }

        return empty($reasons);
    }

    /**
     * Solo un recorrido en curso recibe GPS, cambios de compactadas y puede finalizarse.
     */
    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    /**
     * Las sustituciones se registran antes o durante el recorrido, nunca después de cerrarlo.
     */
    public function acceptsSubstitutions(): bool
    {
        return in_array($this->status, [self::STATUS_SCHEDULED, self::STATUS_RESCHEDULED, self::STATUS_IN_PROGRESS], true);
    }

    /**
     * Estados en los que la programación ya no se puede modificar ni eliminar
     * (indicación del docente: no alterar programaciones iniciadas, finalizadas o canceladas).
     *
     * @var list<string>
     */
    public const LOCKED_STATUSES = [self::STATUS_IN_PROGRESS, self::STATUS_FINISHED, self::STATUS_CANCELLED];

    public function isLocked(): bool
    {
        return in_array($this->status, self::LOCKED_STATUSES, true);
    }

    /**
     * Mensaje para el usuario cuando intenta alterar una programación bloqueada.
     */
    public function lockedMessage(): string
    {
        $reason = match ($this->status) {
            self::STATUS_IN_PROGRESS => 'ya inició su recorrido',
            self::STATUS_FINISHED => 'ya fue finalizada',
            self::STATUS_CANCELLED => 'fue cancelada',
            default => 'no admite cambios',
        };

        return "La programación {$this->code} {$reason}; no se puede modificar ni eliminar.";
    }

    /**
     * Inicia el recorrido.
     */
    public function start(): void
    {
        $this->update([
            'status' => self::STATUS_IN_PROGRESS,
            'real_start_time' => now(),
        ]);
    }

    /**
     * Finaliza el recorrido.
     */
    public function finish(): void
    {
        $this->update([
            'status' => self::STATUS_FINISHED,
            'real_end_time' => now(),
        ]);
    }

    /**
     * Obtiene las coordenadas del polígono de la zona asociada (del modelo Zone de Fabiana).
     *
     * @return array<int, array{0: float, 1: float}>|null
     */
    public function getZonePolygon(): ?array
    {
        if ($this->zone_id && $this->zoneModel) {
            return $this->zoneModel->coordinates;
        }

        $cleanName = trim(str_replace(['- JLO', 'Sector', 'Urb.'], '', (string) $this->zone));

        $zone = Zone::where('name', $this->zone)
            ->orWhere('name', 'like', "%{$cleanName}%")
            ->orWhereHas('sector', function ($q) use ($cleanName) {
                $q->where('name', 'like', "%{$cleanName}%");
            })
            ->first();

        return $zone?->coordinates;
    }

    /**
     * Minutos transcurridos desde el último punto GPS reportado.
     */
    public function getMinutesSinceLastGps(): ?int
    {
        $lastPoint = $this->gpsPoints()->latest('recorded_at')->first();

        if (! $lastPoint || ! $lastPoint->recorded_at) {
            return null;
        }

        return (int) $lastPoint->recorded_at->diffInMinutes(now());
    }
}
