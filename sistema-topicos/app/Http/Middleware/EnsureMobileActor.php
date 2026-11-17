<?php

namespace App\Http\Middleware;

use App\Models\Citizen;
use App\Models\Personnel;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Las dos apps móviles usan tokens de Sanctum. Este middleware impide que el token de
 * un ciudadano sirva en la API del conductor y viceversa.
 *
 * Uso: ->middleware('mobile.actor:personnel') o ->middleware('mobile.actor:citizen')
 */
class EnsureMobileActor
{
    public function handle(Request $request, Closure $next, string $actor): Response
    {
        $class = $actor === 'citizen' ? Citizen::class : Personnel::class;

        if (! $request->user() instanceof $class) {
            return response()->json(['message' => 'Este token no corresponde a esta aplicación.'], 403);
        }

        return $next($request);
    }
}
