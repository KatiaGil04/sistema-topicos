<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contract extends Model
{
    use HasFactory;

    protected $table = 'contracts';

    const STATUS_ACTIVE = 1;

    const STATUS_INACTIVE = 0; // O finalizado

    /**
     * REGLA DE NEGOCIO: meses que debe esperar una persona para ser contratada
     * nuevamente luego de terminar un contrato temporal. Modifique aquí este valor.
     */
    const REHIRE_WAITING_MONTHS = 1;

    protected $fillable = [
        'personnel_id',
        'contract_type_id',
        'start_date',
        'end_date',
        'salary',
        'trial_period',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'salary' => 'decimal:2',
        'status' => 'integer',
    ];

    // Scope para contratos activos
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Contratos activos cuya fecha de finalización es anterior a hoy.
     */
    public function scopeExpired(Builder $query): Builder
    {
        return $query->active()
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<', today());
    }

    /**
     * Contratos vigentes en la fecha indicada: empezaron en o antes de esa fecha y no habían terminado.
     * Un contrato sin fecha de fin (Permanente o Nombrado) solo cuenta mientras siga activo.
     */
    public function scopeValidOn(Builder $query, string $date): Builder
    {
        return $query->whereDate('start_date', '<=', $date)
            ->where(function (Builder $query) use ($date) {
                $query->whereDate('end_date', '>=', $date)
                    ->orWhere(fn (Builder $query) => $query->whereNull('end_date')->where('status', self::STATUS_ACTIVE));
            });
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    // Relación con el personal
    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }

    // Relación con el tipo de contrato
    public function contractType(): BelongsTo
    {
        return $this->belongsTo(ContractType::class);
    }
}
