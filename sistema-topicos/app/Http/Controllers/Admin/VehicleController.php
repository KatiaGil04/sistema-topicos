<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VehicleRequest;
use App\Models\Brand;
use App\Models\BrandModel;
use App\Models\Vehicle;
use App\Models\VehicleColor;
use App\Models\VehicleType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $vehicles = Vehicle::with(['type:id,name', 'brand:id,name', 'model:id,name', 'color:id,name,rgb_code', 'images'])
                ->orderByDesc('created_at')->orderByDesc('id')->get()
                ->map(fn (Vehicle $vehicle) => $this->toArray($vehicle));

            return response()->json(['data' => $vehicles]);
        }

        return view('admin.vehicles.index', [
            'types' => VehicleType::active()->orderBy('name')->get(['id', 'name']),
            'colors' => VehicleColor::active()->orderBy('name')->get(['id', 'name', 'rgb_code']),
        ]);
    }

    public function brandOptions(Request $request): JsonResponse
    {
        $include = $request->integer('include');

        $brands = Brand::query()
            ->where(function ($query) use ($include) {
                $query->where(function ($q) {
                    $q->where('status', Brand::STATUS_ACTIVE)
                        ->whereHas('models', fn ($m) => $m->where('status', BrandModel::STATUS_ACTIVE));
                });

                if ($include) {
                    $query->orWhere('id', $include);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json(['data' => $brands]);
    }

    public function modelOptions(Request $request, Brand $brand): JsonResponse
    {
        $include = $request->integer('include');

        $models = BrandModel::query()
            ->where('brand_id', $brand->id)
            ->where(function ($query) use ($include) {
                $query->where('status', BrandModel::STATUS_ACTIVE);

                if ($include) {
                    $query->orWhere('id', $include);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json(['data' => $models]);
    }

    public function store(VehicleRequest $request): JsonResponse|RedirectResponse
    {
        $vehicle = Vehicle::create($request->validated());

        return $this->respond($request, 'Vehículo registrado correctamente.', $vehicle);
    }

    public function update(VehicleRequest $request, Vehicle $vehicle): JsonResponse|RedirectResponse
    {
        $vehicle->update($request->validated());

        return $this->respond($request, 'Vehículo actualizado correctamente.', $vehicle->fresh());
    }

    public function toggleStatus(Request $request, Vehicle $vehicle): JsonResponse|RedirectResponse
    {
        if ($vehicle->isActive()) {
            $vehicle->update(['status' => Vehicle::STATUS_INACTIVE]);
            $message = 'Vehículo desactivado.';
        } else {
            $duplicatedCode = Vehicle::active()
                ->where('code', $vehicle->code)->whereKeyNot($vehicle->getKey())->exists();
            $duplicatedPlate = Vehicle::active()
                ->where('plate', $vehicle->plate)->whereKeyNot($vehicle->getKey())->exists();

            if ($duplicatedCode || $duplicatedPlate) {
                $reason = $duplicatedCode ? 'el código' : 'la placa';

                return $this->respond(
                    $request,
                    "No se puede activar: ya existe otro vehículo activo con {$reason}.",
                    null,
                    success: false,
                    status: 422,
                );
            }

            $vehicle->update(['status' => Vehicle::STATUS_ACTIVE]);
            $message = 'Vehículo activado.';
        }

        return $this->respond($request, $message, $vehicle->fresh());
    }

    public function destroy(Request $request, Vehicle $vehicle): JsonResponse|RedirectResponse
    {
        $paths = $vehicle->images()->pluck('image')->all();

        $vehicle->delete();

        foreach ($paths as $path) {
            Storage::disk('public')->delete($path);
        }

        return $this->respond($request, 'Vehículo eliminado correctamente.', null);
    }

    private function toArray(Vehicle $vehicle): array
    {
        $primary = $vehicle->images->firstWhere('profile', true) ?? $vehicle->images->first();

        return [
            'id' => $vehicle->id,
            'code' => $vehicle->code,
            'name' => $vehicle->name,
            'plate' => $vehicle->plate,
            'year' => $vehicle->year,
            'type_id' => $vehicle->type_id,
            'type_name' => $vehicle->type?->name ?? '—',
            'brand_id' => $vehicle->brand_id,
            'brand_name' => $vehicle->brand?->name ?? '—',
            'model_id' => $vehicle->model_id,
            'model_name' => $vehicle->model?->name ?? '—',
            'color_id' => $vehicle->color_id,
            'color_name' => $vehicle->color?->name ?? '—',
            'color_rgb' => $vehicle->color?->rgb_code,
            'load_capacity' => $vehicle->load_capacity,
            'fuel_capacity_l' => $vehicle->fuel_capacity_l,
            'compaction_capacity_tn' => $vehicle->compaction_capacity_tn,
            'occupant_capacity' => $vehicle->occupant_capacity,
            'description' => $vehicle->description,
            'status' => $vehicle->status,
            'image_count' => $vehicle->images->count(),
            'primary_image_url' => $primary ? Storage::disk('public')->url($primary->image) : null,
            'images' => $vehicle->images->map(fn ($img) => [
                'id' => $img->id,
                'url' => Storage::disk('public')->url($img->image),
                'is_primary' => $img->profile,
            ])->values(),
            'created_at' => $vehicle->created_at?->format('d/m/Y'),
            'created_at_sort' => $vehicle->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $vehicle->updated_at?->format('d/m/Y'),
            'updated_at_sort' => $vehicle->updated_at?->format('Y-m-d H:i:s'),
            'created_at_full' => $vehicle->created_at?->format('d/m/Y H:i'),
            'updated_at_full' => $vehicle->updated_at?->format('d/m/Y H:i'),
        ];
    }

    private function respond(
        Request $request,
        string $message,
        ?Vehicle $vehicle,
        bool $success = true,
        int $status = 200,
    ): JsonResponse|RedirectResponse {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
                'data' => $vehicle ? $this->toArray($vehicle->load(['type', 'brand', 'model', 'color', 'images'])) : null,
            ], $status);
        }

        return redirect()->route('admin.vehicles.index')
            ->with($success ? 'success' : 'error', $message);
    }
}
