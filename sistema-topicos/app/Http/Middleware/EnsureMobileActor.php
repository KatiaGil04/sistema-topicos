<?php

namespace App\Http\Middleware;

use App\Models\Citizen;
use App\Models\Personnel;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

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
