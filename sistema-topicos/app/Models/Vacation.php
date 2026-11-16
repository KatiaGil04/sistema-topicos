<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Vacation extends Model
{
    use HasFactory;

    protected $table = 'vacations';

    const STATUS_PENDING = 0;

    const STATUS_APPROVED = 1;

    const STATUS_REJECTED = 2;

    /**
     * REGLA DE NEGOCIO: días de vacaciones que tiene disponibles cada persona por año.
     * Modifique aquí este valor.
     */
    const DAYS_PER_YEAR = 30;

    /**
     * @var array<int, string>
     */
    const STATUS_LABELS = [
        self::STATUS_PENDING => 'Pendiente',
        self::STATUS_APPROVED => 'Aprobada',
        self::STATUS_REJECTED => 'Rechazada',
    ];

    protected $fillable = [
        'personnel_id',
        'days_requested',
        'start_date',
        'end_date',
        'notes',
        'status',
        'reviewed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'days_requested' => 'integer',
            'status' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? '—';
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    /**
     * Solicitudes pendientes o aprobadas (las que ocupan fechas).
     */
    public function scopeOccupyingDates(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_APPROVED]);
    }

    /**
     * Solicitudes cuyo rango de fechas se cruza con [$startDate, $endDate].
     */
    public function scopeOverlapping(Builder $query, Carbon|string $startDate, Carbon|string $endDate): Builder
    {
        return $query->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate);
    }

    /**
     * Vacaciones aprobadas que cubren la fecha indicada.
     */
    public function scopeApprovedOn(Builder $query, Carbon|string $date): Builder
    {
        return $query->approved()->overlapping($date, $date);
    }

    /**
     * Días de vacaciones aprobados de una persona en un año (según la fecha de inicio).
     */
    public static function approvedDaysFor(int $personnelId, int $year): int
    {
        return (int) static::approved()
            ->where('personnel_id', $personnelId)
            ->whereYear('start_date', $year)
            ->sum('days_requested');
    }

    /**
     * Días de vacaciones disponibles de una persona en un año.
     */
    public static function availableDaysFor(int $personnelId, int $year): int
    {
        return max(0, self::DAYS_PER_YEAR - self::approvedDaysFor($personnelId, $year));
    }
}
