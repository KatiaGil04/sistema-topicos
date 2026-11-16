<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserType extends Model
{
    public const STATUS_ACTIVE = 1;

    public const STATUS_INACTIVE = 0;

    /** Tipo sembrado con acceso total (no depende de los permisos marcados). */
    public const ADMINISTRATOR = 'Administrador';

    protected $fillable = ['name', 'description', 'full_access', 'status'];

    protected function casts(): array
    {
        return [
            'full_access' => 'boolean',
            'status' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** Permisos por defecto del perfil: se copian al usuario al crearlo o al cambiarle el tipo. */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    public static function administrator(): self
    {
        return self::firstOrCreate(
            ['name' => self::ADMINISTRATOR],
            ['description' => 'Acceso total al sistema.', 'full_access' => true, 'status' => self::STATUS_ACTIVE],
        );
    }
}
