<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PersonnelGroup extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 1;

    public const STATUS_INACTIVE = 0;

    protected $fillable = [
        'name',
        'shift_id',
        'zone_id',
        'vehicle_id',
        'driver_id',
        'assistant1_id',
        'assistant2_id',
        'work_days',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'work_days' => 'array',
            'status' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function statusLabel(): string
    {
        return $this->isActive() ? 'Activo' : 'Inactivo';
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'driver_id');
    }

    public function assistant1(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'assistant1_id');
    }

    public function assistant2(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'assistant2_id');
    }

    public function assistantsText(): string
    {
        $assistants = [];
        if ($this->assistant1) {
            $assistants[] = $this->assistant1->first_name.' '.$this->assistant1->last_name;
        }
        if ($this->assistant2) {
            $assistants[] = $this->assistant2->first_name.' '.$this->assistant2->last_name;
        }

        return implode(', ', $assistants);
    }

    public function operations(): HasMany
    {
        return $this->hasMany(Operation::class);
    }
}
