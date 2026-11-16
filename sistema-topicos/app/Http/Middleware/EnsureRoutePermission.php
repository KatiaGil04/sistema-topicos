<?php

namespace App\Http\Middleware;

use App\Support\PermissionRegistry;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exige el permiso de cada ruta del panel admin según PermissionRegistry
 * (ej. admin.vehicle-colors.store → colors.create). También saca de la sesión
 * a un usuario que fue desactivado mientras estaba conectado.
 */
class EnsureRoutePermission
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isActive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = 'Tu usuario está desactivado. Comunícate con el administrador.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 403)
                : redirect()->route('login')->withErrors(['email' => $message]);
        }

        $ability = PermissionRegistry::abilityForRoute($request->route()?->getName());

        if ($user && $ability && Gate::forUser($user)->denies($ability)) {
            $message = 'No tienes permiso para realizar esta acción.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 403)
                : abort(403, $message);
        }

        return $next($request);
    }
}
