<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Ciudadano registrado desde la app móvil (Avance 09). Se autentica con token de Sanctum
 * en /api/citizen/...; no tiene acceso al panel web.
 */
class Citizen extends Authenticatable
{
    use HasApiTokens, HasFactory;

    protected $fillable = [
        'dni',
        'first_name',
        'last_name',
        'email',
        'password',
        'zone_id',
        'status',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'status' => 'boolean',
        ];
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(ServiceRating::class);
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }
}
