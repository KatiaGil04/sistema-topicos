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
}
