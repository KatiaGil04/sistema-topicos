<?php

namespace App\Models;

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

    use HasFactory;

    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;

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

    private ?array $permissionNames = null;

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    protected $appends = [
        'profile_photo_url',
    ];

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
        return (int) ($this->status ?? self::STATUS_ACTIVE) === self::STATUS_ACTIVE;
    }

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

    public function applyTypePermissions(): void
    {
        $ids = $this->userType ? $this->userType->permissions()->pluck('permissions.id') : [];

        $this->permissions()->sync($ids);
        $this->forgetCachedPermissions();
    }

    public function forgetCachedPermissions(): void
    {
        $this->permissionNames = null;
        $this->unsetRelation('permissions');
    }

    public function fullName(): string
    {
        return trim($this->name.' '.$this->last_name);
    }

    public function profilePhotoUrl(): Attribute
    {
        return Attribute::get(fn (): string => $this->profile_photo_path
            ? asset('storage/'.$this->profile_photo_path)
            : $this->defaultProfilePhotoUrl());
    }
}
