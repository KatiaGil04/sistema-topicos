<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PersonnelType extends Model
{
    use HasFactory; // Para usar seeders o tests

    protected $table = 'personnel_types';

    public const STATUS_ACTIVE = 1;

    public const STATUS_INACTIVE = 0;

    /** Nombre del tipo de personal que debe registrar datos de conductor (licencia). */
    public const DRIVER_NAME = 'Conductor';

    protected $fillable = [
        'name',
        'description',
        'status',
        'is_protected',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'is_protected' => 'boolean',
        ];
    }

    // Scope para filtrar fácilmente los tipos activos
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    // Helper para verificar el estatus
    public function isActive(): bool
    {
        return (int) $this->status === self::STATUS_ACTIVE;
    }

    public function personnel()
    {
        return $this->hasMany(Personnel::class);
    }
}
