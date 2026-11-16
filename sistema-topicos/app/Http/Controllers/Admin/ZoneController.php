<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ZoneRequest;
use App\Models\District;
use App\Models\Sector;
use App\Models\Zone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ZoneController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $zones = Zone::with('sector.district')
                ->orderByDesc('created_at')->orderByDesc('id')->get()
                ->map(fn (Zone $zone) => $this->toArray($zone));

            return response()->json(['data' => $zones]);
        }

        return view('admin.zones.index', [
            'districts' => District::orderBy('name')->get(['id', 'name']),
            'sectors' => Sector::orderBy('name')->get(['id', 'name', 'district_id']),
        ]);
    }

    public function map(): View
    {
        return view('admin.zones.map');
    }

    public function mapData(): JsonResponse
    {
        $zones = Zone::with('sector.district')->orderBy('name')->get()
            ->map(fn (Zone $zone): array => [
                'id' => $zone->id,
                'name' => $zone->name,
                'description' => $zone->description,
                'status' => $zone->status,
                'coordinates' => $zone->coordinates ?? [],
                'district_id' => $zone->sector?->district_id,
                'district_name' => $zone->sector?->district?->name,
                'province' => $zone->sector?->district?->province,
                'department' => $zone->sector?->district?->department,
            ]);

        return response()->json(['data' => $zones]);
    }

    /**
     * Crear, editar y ver usan la misma pantalla (admin.zones.editor); solo cambia el modo.
     */
    public function create(): View
    {
        return $this->editor(new Zone, 'create');
    }

    public function store(ZoneRequest $request): JsonResponse|RedirectResponse
    {
        $zone = Zone::create($request->validated());

        return $this->respond($request, 'Zona registrada correctamente.', $zone);
    }

    public function show(Zone $zone): View
    {
        return $this->editor($zone, 'view');
    }

    public function edit(Zone $zone): View
    {
        return $this->editor($zone, 'edit');
    }

    public function update(ZoneRequest $request, Zone $zone): JsonResponse|RedirectResponse
    {
        $zone->update($request->validated());

        return $this->respond($request, 'Zona actualizada correctamente.', $zone->fresh());
    }

    /**
     * Baja lógica: activa o desactiva la zona sin borrar el registro,
     * para conservar el historial de programaciones y operaciones.
     */
    public function toggleStatus(Request $request, Zone $zone): JsonResponse|RedirectResponse
    {
        if ($zone->isActive()) {
            // TODO (Programación): bloquear si tiene programaciones futuras vigentes.
            $zone->update(['status' => Zone::STATUS_INACTIVE]);
            $message = 'Zona desactivada.';
        } else {
            $duplicated = Zone::active()
                ->where('name', $zone->name)
                ->whereKeyNot($zone->getKey())
                ->exists();

            if ($duplicated) {
                return $this->respond(
                    $request,
                    'No se puede activar: ya existe otra zona activa con el mismo nombre.',
                    null,
                    success: false,
                    status: 422,
                );
            }

            // Mientras estuvo inactiva pudo registrarse otra zona encima de su perímetro.
            $overlapping = Zone::firstOverlapping($zone->coordinates ?? [], $zone->id);

            if ($overlapping) {
                return $this->respond(
                    $request,
                    "No se puede activar: su límite se superpone con la zona activa «{$overlapping->name}».",
                    null,
                    success: false,
                    status: 422,
                );
            }

            $zone->update(['status' => Zone::STATUS_ACTIVE]);
            $message = 'Zona activada.';
        }

        return $this->respond($request, $message, $zone->fresh());
    }

    /**
     * Eliminación física. Para conservar el historial, usa la baja lógica.
     */
    public function destroy(Request $request, Zone $zone): JsonResponse|RedirectResponse
    {
        $zone->delete();

        return $this->respond($request, 'Zona eliminada correctamente.', null);
    }

    private function editor(Zone $zone, string $mode): View
    {
        $zone->loadMissing('sector');

        // Sectores activos más el que la zona ya tiene, aunque ahora esté inactivo (para no perder el valor guardado).
        $sectors = Sector::query()
            ->where(function ($query) use ($zone) {
                $query->where('status', Sector::STATUS_ACTIVE);

                if ($zone->sector_id) {
                    $query->orWhere('id', $zone->sector_id);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'district_id']);

        // Perímetros de las demás zonas activas: se dibujan como referencia y para avisar de superposiciones.
        $otherZones = Zone::active()
            ->when($zone->exists, fn ($query) => $query->whereKeyNot($zone->id))
            ->orderBy('name')
            ->get(['id', 'name', 'coordinates'])
            ->map(fn (Zone $other) => [
                'id' => $other->id,
                'name' => $other->name,
                'coordinates' => $other->coordinates,
            ]);

        return view('admin.zones.editor', [
            'zone' => $zone,
            'mode' => $mode,
            'districts' => District::orderBy('name')->get(['id', 'name', 'province', 'department']),
            'sectors' => $sectors,
            'otherZones' => $otherZones,
        ]);
    }

    private function toArray(Zone $zone): array
    {
        return [
            'id' => $zone->id,
            'name' => $zone->name,
            'area_m2' => (float) $zone->area_m2,
            'sector_id' => $zone->sector_id,
            'sector_name' => $zone->sector?->name ?? '—',
            'district_id' => $zone->sector?->district_id,
            'district_name' => $zone->sector?->district?->name ?? '—',
            'description' => $zone->description,
            'status' => $zone->status,
            'created_at' => $zone->created_at?->format('d/m/Y'),
            'created_at_sort' => $zone->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $zone->updated_at?->format('d/m/Y'),
            'updated_at_sort' => $zone->updated_at?->format('Y-m-d H:i:s'),
            'created_at_full' => $zone->created_at?->format('d/m/Y H:i'),
            'updated_at_full' => $zone->updated_at?->format('d/m/Y H:i'),
        ];
    }

    private function respond(
        Request $request,
        string $message,
        ?Zone $zone,
        bool $success = true,
        int $status = 200,
    ): JsonResponse|RedirectResponse {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
                'data' => $zone ? $this->toArray($zone->load('sector.district')) : null,
            ], $status);
        }

        return redirect()->route('admin.zones.index')
            ->with($success ? 'success' : 'error', $message);
    }
}
