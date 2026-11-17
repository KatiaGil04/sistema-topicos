<?php

namespace App\Models;

use Database\Factories\IncidentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Incident extends Model
{
    /** @use HasFactory<IncidentFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'incident_type_id',
        'operation_id',
        'user_id',
        'urgency',
        'status',
        'zone',
        'zone_id',
        'vehicle',
        'vehicle_id',
        'description',
        'photo_path',
        'latitude',
        'longitude',
        'reported_at',
        'resolved_at',
        'closed_at',
        'resolution_notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reported_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function ($incident) {
            if (empty($incident->code)) {
                $year = now()->format('Y');
                $nextId = (static::max('id') ?? 0) + 1;
                $incident->code = sprintf('INC-%s-%04d', $year, $nextId);
            }
            if (empty($incident->reported_at)) {
                $incident->reported_at = now();
            }
        });
    }

    /**
     * Tipo de incidencia asociado.
     */
    public function incidentType(): BelongsTo
    {
        return $this->belongsTo(IncidentType::class);
    }

    /**
     * Operación asociada a la incidencia.
     */
    public function operation(): BelongsTo
    {
        return $this->belongsTo(Operation::class);
    }

    /**
     * Zona asociada (modelo de Fabiana).
     */
    public function zoneModel(): BelongsTo
    {
        return $this->belongsTo(Zone::class, 'zone_id');
    }

    /**
     * Vehículo asociado (modelo de Franco).
     */
    public function vehicleModel(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    /**
     * Usuario que reportó la incidencia.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Historial de cambios de estado y atención.
     */
    public function histories(): HasMany
    {
        return $this->hasMany(IncidentHistory::class)->orderByDesc('created_at');
    }
}
