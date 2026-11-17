<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory;

    protected $table = 'attendances';

    // Constantes para el tipo de marcación
    const TYPE_ENTRY = 1;

    const TYPE_EXIT = 2;

    // Constantes para el estado de asistencia
    const STATUS_PRESENT = 1;

    const STATUS_ABSENT = 0;

    protected $fillable = [
        'personnel_id',
        'shift_id',
        'date',
        'time',
        'type',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'type' => 'integer',
            'status' => 'integer',
        ];
    }

    // Relación con el personal
    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }

    // Relación con el turno
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    // Scope útil para filtrar asistencias de hoy
    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('date', now()->toDateString());
    }
}
