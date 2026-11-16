<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\Operation;
use App\Models\OperationCrew;
use App\Models\Personnel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Convierte las operaciones (programaciones diarias) al JSON que consume la app móvil
 * del conductor (Avance 08). Contrato completo en mobile_conductor/API_CONTRACT.md.
 *
 * Una "programación" de la app = una fila de `operations` (una fecha concreta).
 * Un "recorrido" de la app = esa misma operación una vez iniciada (EN_RECORRIDO / FINALIZADA).
 */
class MobileOperationPresenter
{
    private const DAY_LABELS = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];

    private const DAY_NUMBERS = [
        'domingo' => 0, 'lunes' => 1, 'martes' => 2, 'miercoles' => 3,
        'jueves' => 4, 'viernes' => 5, 'sabado' => 6,
    ];

    /** Relaciones que necesita cualquier respuesta de la app. */
    public const WITH = [
        'shiftModel', 'zoneModel', 'vehicleModel', 'schedule', 'personnelGroup',
        'assistantOne', 'assistantTwo', 'activeCrews.personnel',
    ];

    /** Operaciones donde el personal es el conductor (columna driver_id o tripulación activa). */
    public static function forDriver(Personnel $driver): Builder
    {
        return Operation::query()->where(function (Builder $query) use ($driver) {
            $query->where('driver_id', $driver->id)
                ->orWhereHas('activeCrews', fn (Builder $crew) => $crew
                    ->where('personnel_id', $driver->id)
                    ->where(fn (Builder $role) => $role
                        ->where('role', 'like', '%onductor%')
                        ->orWhere('role', 'like', '%hofer%')));
        });
    }

    public static function schedule(Operation $operation): array
    {
        return [
            'id' => $operation->id,
            'code' => $operation->code,
            'date' => $operation->date?->toDateString(),
            'status' => $operation->status,
            'zone' => self::zone($operation),
            'vehicle' => self::vehicle($operation),
            'shift' => self::shift($operation),
            'days' => self::days($operation),
            'helpers' => self::helpers($operation),
        ];
    }

    public static function route(Operation $operation): array
    {
        return [
            'id' => $operation->id,
            'schedule_id' => $operation->id,
            'code' => $operation->code,
            'status' => match ($operation->status) {
                Operation::STATUS_IN_PROGRESS => 'in_progress',
                Operation::STATUS_FINISHED => 'completed',
                Operation::STATUS_CANCELLED => 'cancelled',
                default => 'scheduled',
            },
            'started_at' => $operation->real_start_time?->toIso8601String(),
            'ended_at' => $operation->real_end_time?->toIso8601String(),
            'zone' => self::zone($operation),
            'vehicle' => self::vehicle($operation),
            'shift' => self::shift($operation),
            'helpers' => self::helpers($operation),
            'observation' => $operation->driver_observation,
        ];
    }

    public static function routeWithPoints(Operation $operation): array
    {
        $points = $operation->gpsPoints()->reorder('recorded_at')->get()->map(fn ($point) => [
            'latitude' => (float) $point->latitude,
            'longitude' => (float) $point->longitude,
            'accuracy' => null,
            'speed' => $point->speed !== null ? (float) $point->speed : null,
            'recorded_at' => $point->recorded_at?->toIso8601String(),
        ])->values();

        return self::route($operation) + ['points' => $points];
    }

    /**
     * Asistencia del personal de la operación. Usa la misma fuente que el panel web
     * (syncCrewAttendances + operation_crews) para que la app y canStart() coincidan.
     *
     * @return list<array<string, mixed>>
     */
    public static function attendance(Operation $operation, Personnel $me): array
    {
        $crews = $operation->activeCrews;

        if ($crews->isNotEmpty()) {
            return $crews
                ->sortBy(fn (OperationCrew $crew) => self::isDriverRole($crew->role) ? 0 : 1)
                ->map(function (OperationCrew $crew) use ($me) {
                    $isMe = $crew->personnel_id === $me->id || ($crew->dni && $crew->dni === $me->dni);

                    return [
                        'employee_id' => $crew->personnel_id ?? $crew->id,
                        'name' => $isMe ? 'Conductor (Tú)' : $crew->person_name,
                        'role' => self::isDriverRole($crew->role) ? 'driver' : 'helper',
                        'is_me' => $isMe,
                        'status' => match ($crew->attendance_status) {
                            'asistio' => 'present',
                            'falto' => 'absent',
                            default => 'pending',
                        },
                    ];
                })->values()->all();
        }

        // Operaciones sin tripulación registrada: se arma con driver/assistant_* y la tabla attendances.
        $date = $operation->date?->toDateString() ?? today()->toDateString();
        $people = collect([
            ['person' => $operation->driver, 'role' => 'driver'],
            ['person' => $operation->assistantOne, 'role' => 'helper'],
            ['person' => $operation->assistantTwo, 'role' => 'helper'],
        ])->filter(fn ($row) => $row['person'] !== null);

        return $people->map(function ($row) use ($date, $me) {
            /** @var Personnel $person */
            $person = $row['person'];
            $mark = Attendance::where('personnel_id', $person->id)->whereDate('date', $date)->latest('time')->first();
            $isMe = $person->id === $me->id;

            return [
                'employee_id' => $person->id,
                'name' => $isMe ? 'Conductor (Tú)' : self::fullName($person),
                'role' => $row['role'],
                'is_me' => $isMe,
                'status' => $mark === null ? 'pending' : ((int) $mark->status === Attendance::STATUS_PRESENT ? 'present' : 'absent'),
            ];
        })->values()->all();
    }

    public static function fullName(Personnel $person): string
    {
        return trim($person->first_name.' '.$person->last_name);
    }

    public static function isDriverRole(?string $role): bool
    {
        $role = mb_strtolower((string) $role);

        return str_contains($role, 'conductor') || str_contains($role, 'chofer');
    }

    public static function zone(Operation $operation): array
    {
        $zone = $operation->zoneModel;

        return [
            'id' => $zone?->id ?? 0,
            'name' => $zone?->name ?? (string) $operation->zone,
            // Perímetro de la zona [[lat, lng], ...] para dibujarlo en el mapa.
            'coordinates' => $zone?->coordinates ?? [],
        ];
    }

    public static function vehicle(Operation $operation): array
    {
        $vehicle = $operation->vehicleModel;

        return [
            'id' => $vehicle?->id ?? 0,
            'name' => $vehicle?->name ?: ($vehicle?->code ?? (string) $operation->vehicle),
            'plate' => $vehicle?->plate ?? '',
            'code' => $vehicle?->code ?? (string) $operation->vehicle,
        ];
    }

    public static function shift(Operation $operation): array
    {
        $shift = $operation->shiftModel;

        return [
            'id' => $shift?->id ?? 0,
            'name' => $shift?->name ?? (string) $operation->shift,
            'start_time' => self::hhmm($shift?->start_time ?? $operation->scheduled_start_time),
            'end_time' => self::hhmm($shift?->end_time ?? $operation->scheduled_end_time),
        ];
    }

    /** @return list<array{id: int, name: string}> */
    public static function helpers(Operation $operation): array
    {
        $assistants = collect([$operation->assistantOne, $operation->assistantTwo])->filter();

        if ($assistants->isNotEmpty()) {
            return $assistants->map(fn (Personnel $p) => ['id' => $p->id, 'name' => self::fullName($p)])->values()->all();
        }

        return $operation->activeCrews
            ->filter(fn (OperationCrew $crew) => ! self::isDriverRole($crew->role))
            ->map(fn (OperationCrew $crew) => ['id' => $crew->personnel_id ?? $crew->id, 'name' => $crew->person_name])
            ->values()->all();
    }

    /** @return list<string> Días de la programación: ["Lun", "Mar", ...] */
    private static function days(Operation $operation): array
    {
        $raw = $operation->schedule?->weekdays ?? $operation->personnelGroup?->work_days ?? [];

        $numbers = collect($raw)
            ->map(fn ($day) => is_numeric($day)
                ? (int) $day
                : (self::DAY_NUMBERS[strtr(mb_strtolower(trim((string) $day)), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u'])] ?? null))
            ->filter(fn ($day) => $day !== null && $day >= 0 && $day <= 6)
            ->unique()
            // Lunes primero, domingo al final.
            ->sortBy(fn ($day) => $day === 0 ? 7 : $day)
            ->values();

        if ($numbers->isEmpty() && $operation->date) {
            $numbers = collect([$operation->date->dayOfWeek]);
        }

        return $numbers->map(fn ($day) => self::DAY_LABELS[$day])->all();
    }

    private static function hhmm(?string $time): string
    {
        if (! $time) {
            return '';
        }

        try {
            return Carbon::parse($time)->format('H:i');
        } catch (\Throwable) {
            return substr($time, 0, 5);
        }
    }
}
