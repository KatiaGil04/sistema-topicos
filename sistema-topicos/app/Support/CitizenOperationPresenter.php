<?php

namespace App\Support;

use App\Models\Citizen;
use App\Models\Operation;
use App\Models\Zone;

/**
 * JSON de la app móvil del ciudadano (Avance 09). Contrato en mobile_ciudadano/API_CONTRACT.md.
 * Una "programación" = una fila de `operations` de la zona del ciudadano.
 */
class CitizenOperationPresenter
{
    public const WITH = [
        'shiftModel', 'zoneModel.sector', 'vehicleModel', 'driver',
        'assistantOne', 'assistantTwo', 'activeCrews',
    ];

    public static function status(Operation $operation): string
    {
        return match ($operation->status) {
            Operation::STATUS_IN_PROGRESS => 'in_progress',
            Operation::STATUS_FINISHED => 'completed',
            Operation::STATUS_CANCELLED => 'cancelled',
            default => 'scheduled',
        };
    }

    /** Fila de las listas (programaciones e historial). */
    public static function summary(Operation $operation, ?Citizen $citizen = null): array
    {
        $ratings = $operation->relationLoaded('ratings') ? $operation->ratings : $operation->ratings()->get();
        $mine = $citizen ? $ratings->firstWhere('citizen_id', $citizen->id) : null;

        return [
            'id' => $operation->id,
            'code' => $operation->code,
            'date' => $operation->date?->toDateString(),
            'status' => self::status($operation),
            'zone' => ['id' => $operation->zoneModel?->id ?? 0, 'name' => $operation->zoneModel?->name ?? (string) $operation->zone],
            'vehicle' => MobileOperationPresenter::vehicle($operation),
            'shift' => MobileOperationPresenter::shift($operation),
            'started_at' => $operation->real_start_time?->toIso8601String(),
            'ended_at' => $operation->real_end_time?->toIso8601String(),
            'rating' => [
                'average' => $ratings->isEmpty() ? null : round($ratings->avg('rating'), 1),
                'count' => $ratings->count(),
                'mine' => $mine ? ['rating' => $mine->rating, 'comment' => $mine->comment] : null,
            ],
        ];
    }

    /** Detalle de una programación: tripulación y perímetro de la zona para el mapa. */
    public static function detail(Operation $operation, Citizen $citizen): array
    {
        $driverName = $operation->driver
            ? MobileOperationPresenter::fullName($operation->driver)
            : $operation->activeCrews->first(fn ($crew) => MobileOperationPresenter::isDriverRole($crew->role))?->person_name;

        return self::summary($operation, $citizen) + [
            'zone_detail' => self::zone($operation->zoneModel),
            'driver' => $driverName,
            'helpers' => MobileOperationPresenter::helpers($operation),
            'can_rate' => self::canRate($operation, $citizen),
        ];
    }

    /** Recorrido: puntos GPS en orden y el último (posición actual del camión). */
    public static function tracking(Operation $operation): array
    {
        $points = $operation->gpsPoints()->reorder('recorded_at')->get(['latitude', 'longitude', 'speed', 'recorded_at'])
            ->map(fn ($point) => [
                'latitude' => (float) $point->latitude,
                'longitude' => (float) $point->longitude,
                'speed' => $point->speed !== null ? (float) $point->speed : null,
                'recorded_at' => $point->recorded_at?->toIso8601String(),
            ])->values();

        return [
            'id' => $operation->id,
            'status' => self::status($operation),
            'started_at' => $operation->real_start_time?->toIso8601String(),
            'ended_at' => $operation->real_end_time?->toIso8601String(),
            'zone' => self::zone($operation->zoneModel),
            'vehicle' => MobileOperationPresenter::vehicle($operation),
            'points' => $points,
            'last_point' => $points->last(),
        ];
    }

    public static function zone(?Zone $zone): ?array
    {
        if (! $zone) {
            return null;
        }

        return [
            'id' => $zone->id,
            'name' => $zone->name,
            'sector' => $zone->sector?->name,
            'description' => $zone->description,
            // Perímetro [[lat, lng], ...]
            'coordinates' => $zone->coordinates ?? [],
        ];
    }

    public static function citizen(Citizen $citizen): array
    {
        $citizen->loadMissing('zone.sector');

        return [
            'id' => $citizen->id,
            'dni' => $citizen->dni,
            'first_name' => $citizen->first_name,
            'last_name' => $citizen->last_name,
            'full_name' => $citizen->fullName(),
            'email' => $citizen->email,
            'zone' => self::zone($citizen->zone),
            'ratings_count' => $citizen->ratings()->count(),
            'member_since' => $citizen->created_at?->toDateString(),
        ];
    }

    /** Solo se califica un recorrido finalizado de la propia zona. */
    public static function canRate(Operation $operation, Citizen $citizen): bool
    {
        return $operation->status === Operation::STATUS_FINISHED
            && $citizen->zone_id !== null
            && (int) $operation->zone_id === (int) $citizen->zone_id;
    }
}
