<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\Permission;
use App\Models\User;
use App\Models\UserType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Jetstream\Features;

class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => function_exists('fake') ? fake()->name() : 'Test User',
            'email' => function_exists('fake') ? fake()->unique()->safeEmail() : ('user_'.Str::random(8).'@example.com'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'remember_token' => Str::random(10),
            'profile_photo_path' => null,
            'current_team_id' => null,
            'user_type_id' => fn () => UserType::administrator()->id,
            'status' => User::STATUS_ACTIVE,
        ];
    }

    public function withoutFullAccess(): static
    {
        return $this->state(fn () => [
            'user_type_id' => UserType::firstOrCreate(
                ['name' => 'Operador'],
                ['full_access' => false, 'status' => UserType::STATUS_ACTIVE],
            )->id,
        ]);
    }

    public function withPermissions(array $permissions): static
    {
        return $this->withoutFullAccess()->afterCreating(function (User $user) use ($permissions): void {
            $ids = collect($permissions)->map(fn (string $name) => Permission::firstOrCreate(
                ['name' => $name],
                ['label' => $name, 'module' => 'Pruebas', 'group' => 'Pruebas'],
            )->id);
            $user->permissions()->sync($ids);
        });
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => User::STATUS_INACTIVE]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function withPersonalTeam(?callable $callback = null): static
    {
        if (! Features::hasTeamFeatures()) {
            return $this->state([]);
        }

        return $this->has(
            Team::factory()
                ->state(fn (array $attributes, User $user) => [
                    'name' => $user->name.'\'s Team',
                    'user_id' => $user->id,
                    'personal_team' => true,
                ])
                ->when(is_callable($callback), $callback),
            'ownedTeams'
        );
    }
}
