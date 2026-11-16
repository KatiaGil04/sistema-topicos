<?php

namespace App\Http\Controllers\Api\Citizen;

use App\Http\Controllers\Controller;
use App\Models\Zone;
use App\Support\CitizenOperationPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Zonas de recolección (públicas: se usan también en el registro). */
class ZoneController extends Controller
{
    public function index(): JsonResponse
    {
        $zones = Zone::active()->with('sector')->orderBy('name')->get()
            ->map(fn (Zone $zone) => CitizenOperationPresenter::zone($zone))->values();

        return response()->json($zones);
    }

    /** Pantalla 2: zona que contiene la ubicación del teléfono. */
    public function locate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $zone = Zone::locate((float) $data['latitude'], (float) $data['longitude']);

        return response()->json(['zone' => CitizenOperationPresenter::zone($zone)]);
    }
}
