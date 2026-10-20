<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Personnel extends Model
{
    use HasFactory;

    protected $table = 'personnels';

    const STATUS_ACTIVE = 1;

    const STATUS_INACTIVE = 0;

    protected $fillable = [
        'dni',
        'personnel_type_id',
        'first_name',
        'last_name',
        'birth_date',
        'phone',
        'email',
        'password',
        'address',
        'photo',
        'status',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'status' => 'integer',
            'password' => 'hashed', // Encripta automáticamente la contraseña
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

    // Relación con el tipo de personal
    public function personnelType(): BelongsTo
    {
        return $this->belongsTo(PersonnelType::class);
    }

    // Datos de conductor (licencia). Solo existe para el tipo de personal Conductor
    public function driverProfile(): HasOne
    {
        return $this->hasOne(DriverProfile::class);
    }

    // Atributo dinámico para la foto
    public function getPhotoUrlAttribute(): ?string
    {
        if (! $this->photo) {
            return null;
        }

        return asset('storage/'.$this->photo);
    }
}
