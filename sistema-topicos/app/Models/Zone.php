<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Zone extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 1;

    public const STATUS_INACTIVE = 0;

    /** Radio ecuatorial de la Tierra (WGS84), el mismo que usa el editor del mapa para medir áreas. */
    private const EARTH_RADIUS_M = 6378137;

    /**
     * Tolerancia en grados (~1 cm) para comparar perímetros: el editor redondea a 7 decimales y el
     * imán del mapa deja vértices "casi" sobre el borde vecino; eso es contacto, no superposición.
     */
    private const OVERLAP_TOLERANCE = 1e-7;

    /** Distancia en grados (~11 cm) a la que se mira hacia dentro de cada borde al comparar perímetros. */
    private const INWARD_PROBE = 1e-6;

    protected $fillable = [
        'sector_id',
        'name',
        'coordinates',
        'description',
        'status',
    ];

    protected $attributes = [
        'status' => self::STATUS_ACTIVE,
    ];

    /**
     * Al asignar el polígono se recalcula el área, así nunca queda desfasada del mapa.
     * Es un mutator (no un evento saving) para que también funcione en seeders con WithoutModelEvents.
     */
    protected function coordinates(): Attribute
    {
        return Attribute::make(
            set: fn (array $points) => [
                'coordinates' => json_encode(array_values($points)),
                'area_m2' => self::geodesicArea($points),
            ],
        );
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }

    protected function casts(): array
    {
        return [
            'coordinates' => 'array',
            'area_m2' => 'decimal:2',
            'status' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function isActive(): bool
    {
        return (int) $this->status === self::STATUS_ACTIVE;
    }

    /**
     * ¿El punto (lat, lng) cae dentro del perímetro de la zona? Estar justo sobre el borde cuenta.
     */
    public function containsPoint(float $lat, float $lng): bool
    {
        $polygon = self::toPlane($this->coordinates ?? []);

        if (count($polygon) < 3) {
            return false;
        }

        $point = [$lng, $lat];

        foreach (self::edges($polygon) as [$start, $end]) {
            if (self::distanceToSegment($point, $start, $end) <= self::OVERLAP_TOLERANCE) {
                return true;
            }
        }

        return self::strictlyInside($point, $polygon);
    }

    /**
     * Zona activa que contiene el punto (app del ciudadano: "Encontrar mi ubicación").
     */
    public static function locate(float $lat, float $lng): ?self
    {
        return self::active()->with('sector')->get()->first(fn (Zone $zone) => $zone->containsPoint($lat, $lng));
    }

    /**
     * Área en m² de un polígono sobre la esfera terrestre (misma fórmula que usa el mapa del editor).
     *
     * @param  array<int, array{0: float|int|string, 1: float|int|string}>  $points  vértices [lat, lng]
     */
    public static function geodesicArea(array $points): float
    {
        $count = count($points);

        if ($count < 3) {
            return 0.0;
        }

        $area = 0.0;

        for ($i = 0; $i < $count; $i++) {
            [$lat1, $lng1] = array_values($points[$i]);
            [$lat2, $lng2] = array_values($points[($i + 1) % $count]);

            $area += deg2rad($lng2 - $lng1) * (2 + sin(deg2rad($lat1)) + sin(deg2rad($lat2)));
        }

        return round(abs($area * self::EARTH_RADIUS_M ** 2 / 2), 2);
    }

    /**
     * Primera zona activa (distinta de $ignoreId) cuyo perímetro se superpone con $points.
     *
     * @param  array<int, array{0: float|int|string, 1: float|int|string}>  $points  vértices [lat, lng]
     */
    public static function firstOverlapping(array $points, ?int $ignoreId = null): ?self
    {
        return self::active()
            ->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->get(['id', 'name', 'coordinates'])
            ->first(fn (Zone $zone) => self::polygonsOverlap($points, $zone->coordinates ?? []));
    }

    /**
     * ¿Comparten superficie dos polígonos? Compartir un borde o tocarse en un vértice no cuenta,
     * porque las zonas vecinas son contiguas. El editor del mapa usa la misma lógica en JS.
     *
     * @param  array<int, array{0: float|int|string, 1: float|int|string}>  $first  vértices [lat, lng]
     * @param  array<int, array{0: float|int|string, 1: float|int|string}>  $second  vértices [lat, lng]
     */
    public static function polygonsOverlap(array $first, array $second): bool
    {
        $a = self::toPlane($first);
        $b = self::toPlane($second);

        if (count($a) < 3 || count($b) < 3 || ! self::boundsIntersect($a, $b)) {
            return false;
        }

        foreach (self::edges($a) as [$p1, $p2]) {
            foreach (self::edges($b) as [$q1, $q2]) {
                if (self::segmentsCross($p1, $p2, $q1, $q2)) {
                    return true;
                }
            }
        }

        // Sin cruces, solo se superponen si una está (total o parcialmente) dentro de la otra.
        return self::hasPointInside($a, $b) || self::hasPointInside($b, $a);
    }

    /**
     * Convierte [lat, lng] a puntos [x, y] = [lng, lat] y quita el vértice de cierre repetido.
     *
     * @return list<array{0: float, 1: float}>
     */
    private static function toPlane(array $points): array
    {
        $plane = array_map(function ($point) {
            [$lat, $lng] = array_values($point);

            return [(float) $lng, (float) $lat];
        }, array_values($points));

        if (count($plane) > 1 && $plane[0] === $plane[count($plane) - 1]) {
            array_pop($plane);
        }

        return $plane;
    }

    /**
     * @return list<array{0: array{0: float, 1: float}, 1: array{0: float, 1: float}}>
     */
    private static function edges(array $polygon): array
    {
        $edges = [];
        $count = count($polygon);

        for ($i = 0; $i < $count; $i++) {
            $edges[] = [$polygon[$i], $polygon[($i + 1) % $count]];
        }

        return $edges;
    }

    private static function boundsIntersect(array $a, array $b): bool
    {
        $axisOverlaps = fn (int $axis) => min(array_column($a, $axis)) <= max(array_column($b, $axis)) + self::OVERLAP_TOLERANCE
            && min(array_column($b, $axis)) <= max(array_column($a, $axis)) + self::OVERLAP_TOLERANCE;

        return $axisOverlaps(0) && $axisOverlaps(1);
    }

    /**
     * Cruce en X de dos segmentos. Si un extremo queda pegado al otro segmento es solo contacto.
     */
    private static function segmentsCross(array $p1, array $p2, array $q1, array $q2): bool
    {
        $opposite = fn (float $u, float $v) => ($u > 0 && $v < 0) || ($u < 0 && $v > 0);

        if (! $opposite(self::cross($q1, $q2, $p1), self::cross($q1, $q2, $p2))
            || ! $opposite(self::cross($p1, $p2, $q1), self::cross($p1, $p2, $q2))) {
            return false;
        }

        foreach ([[$p1, $q1, $q2], [$p2, $q1, $q2], [$q1, $p1, $p2], [$q2, $p1, $p2]] as [$point, $start, $end]) {
            if (self::distanceToSegment($point, $start, $end) <= self::OVERLAP_TOLERANCE) {
                return false;
            }
        }

        return true;
    }

    /**
     * ¿Algún vértice de $polygon, o algún punto justo dentro de sus bordes, cae dentro de $other?
     * Los puntos interiores detectan zonas iguales o contenidas, cuyos vértices quedan sobre el borde.
     */
    private static function hasPointInside(array $polygon, array $other): bool
    {
        // En sentido antihorario el interior queda a la izquierda de cada borde.
        $side = self::signedArea($polygon) > 0 ? 1 : -1;

        foreach (self::edges($polygon) as [$start, $end]) {
            $dx = $end[0] - $start[0];
            $dy = $end[1] - $start[1];
            $length = hypot($dx, $dy);

            if ($length == 0.0) {
                continue;
            }

            $inward = [
                ($start[0] + $end[0]) / 2 - $dy / $length * self::INWARD_PROBE * $side,
                ($start[1] + $end[1]) / 2 + $dx / $length * self::INWARD_PROBE * $side,
            ];

            if (self::strictlyInside($start, $other) || self::strictlyInside($inward, $other)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Dentro del polígono y no sobre su borde (ray casting).
     */
    private static function strictlyInside(array $point, array $polygon): bool
    {
        $inside = false;

        foreach (self::edges($polygon) as [$start, $end]) {
            if (self::distanceToSegment($point, $start, $end) <= self::OVERLAP_TOLERANCE) {
                return false;
            }

            if (($start[1] > $point[1]) !== ($end[1] > $point[1])
                && $point[0] < ($end[0] - $start[0]) * ($point[1] - $start[1]) / ($end[1] - $start[1]) + $start[0]) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }

    private static function cross(array $origin, array $a, array $b): float
    {
        return ($a[0] - $origin[0]) * ($b[1] - $origin[1]) - ($a[1] - $origin[1]) * ($b[0] - $origin[0]);
    }

    private static function signedArea(array $polygon): float
    {
        $area = 0.0;

        foreach (self::edges($polygon) as [$start, $end]) {
            $area += $start[0] * $end[1] - $end[0] * $start[1];
        }

        return $area / 2;
    }

    private static function distanceToSegment(array $point, array $start, array $end): float
    {
        $dx = $end[0] - $start[0];
        $dy = $end[1] - $start[1];
        $lengthSquared = $dx * $dx + $dy * $dy;

        $t = $lengthSquared == 0.0
            ? 0.0
            : max(0.0, min(1.0, (($point[0] - $start[0]) * $dx + ($point[1] - $start[1]) * $dy) / $lengthSquared));

        return hypot($point[0] - ($start[0] + $t * $dx), $point[1] - ($start[1] + $t * $dy));
    }
}
