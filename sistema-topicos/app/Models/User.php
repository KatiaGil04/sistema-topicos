<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    public const STATUS_ACTIVE = 1;

    public const STATUS_INACTIVE = 0;

    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'last_name',
        'dni',
        'birth_date',
        'email',
        'phone',
        'address',
        'user_type_id',
        'status',
        'password',
    ];

    /** Permisos ya cargados en esta petición (evita consultar en cada menú/botón). */
    private ?array $permissionNames = null;

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birth_date' => 'date',
            'status' => 'integer',
        ];
    }

    public function userType(): BelongsTo
    {
        return $this->belongsTo(UserType::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function isActive(): bool
    {
        // Los usuarios creados antes del Avance 07 (sin estado) cuentan como activos.
        return (int) ($this->status ?? self::STATUS_ACTIVE) === self::STATUS_ACTIVE;
    }

    /** Tipo de usuario con acceso total (Administrador): no depende de los permisos marcados. */
    public function hasFullAccess(): bool
    {
        return (bool) $this->userType?->full_access && $this->userType->status === UserType::STATUS_ACTIVE;
    }

    public function hasPermission(string $name): bool
    {
        if ($this->hasFullAccess()) {
            return true;
        }

        $this->permissionNames ??= $this->permissions()->pluck('name')->all();

        return in_array($name, $this->permissionNames, true);
    }

    /**
     * Reemplaza los permisos del usuario por los del perfil de su tipo (vacío si no tiene tipo).
     * Después se pueden personalizar uno por uno en la pantalla de permisos.
     */
    public function applyTypePermissions(): void
    {
        $ids = $this->userType ? $this->userType->permissions()->pluck('permissions.id') : [];

        $this->permissions()->sync($ids);
        $this->forgetCachedPermissions();
    }

    /** Vuelve a leer los permisos después de cambiarlos. */
    public function forgetCachedPermissions(): void
    {
        $this->permissionNames = null;
        $this->unsetRelation('permissions');
    }

    public function fullName(): string
    {
        return trim($this->name.' '.$this->last_name);
    }

    /**
     * Reemplaza la URL de la foto de Jetstream (que usa APP_URL fijo) por una relativa a la
     * dirección con la que se abrió la página, para que la foto cargue también al entrar por
     * 127.0.0.1 o por la IP de la PC (php artisan serve --host=0.0.0.0).
     */
    public function profilePhotoUrl(): Attribute
    {
        return Attribute::get(fn (): string => $this->profile_photo_path
            ? asset('storage/'.$this->profile_photo_path)
            : $this->defaultProfilePhotoUrl());
    }
}
