<?php

namespace App\Providers;

use App\Models\User;
use App\Support\PermissionRegistry;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Permisos del panel (Avance 07). Los usuarios inactivos no pueden nada; el tipo con
        // acceso total (Administrador) puede todo; el resto, solo los permisos marcados.
        // Las habilidades que no son del catálogo siguen su camino normal (políticas de Jetstream, etc.).
        Gate::before(function (User $user, string $ability) {
            if (! PermissionRegistry::exists($ability)) {
                return null;
            }

            return $user->isActive() && $user->hasPermission($ability);
        });
    }
}
