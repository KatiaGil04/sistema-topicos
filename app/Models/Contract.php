<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class Contract extends Model
{
    use HasFactory;

    protected $table = 'contracts';

    const STATUS_ACTIVE = 1;
    const STATUS_INACTIVE = 0; // O finalizado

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