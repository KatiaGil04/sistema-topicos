<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

class Personnel extends Model
{
    // HasApiTokens: tokens de Sanctum para la app móvil del conductor (Avance 08).
    use HasApiTokens;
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

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function vacations(): HasMany
    {
        return $this->hasMany(Vacation::class);
    }

    /**
     * REGLA DE NEGOCIO: solo el personal activo con un contrato activo sin fecha de fin
     * (tipos Permanente y Nombrado) puede solicitar vacaciones.
     */
    public function scopeEligibleForVacation(Builder $query): Builder
    {
        return $query->active()->whereHas('contracts', function (Builder $contracts) {
            $contracts->active()->whereHas('contractType', fn (Builder $type) => $type->where('has_end_date', false));
        });
    }

    /**
     * Personal sin vacaciones aprobadas en la fecha indicada. Usar al asignar personal
     * (conductor o ayudante) en programaciones de rutas.
     */
    public function scopeNotOnVacationOn(Builder $query, Carbon|string $date): Builder
    {
        return $query->whereDoesntHave('vacations', fn (Builder $vacations) => $vacations->approvedOn($date));
    }

    public function isOnVacationOn(Carbon|string $date): bool
    {
        return $this->vacations()->approvedOn($date)->exists();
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
