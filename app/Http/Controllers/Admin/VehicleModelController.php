<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VehicleModelRequest;
use App\Models\Brand;
use App\Models\VehicleModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleModelController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $models = VehicleModel::with('brand:id,name')->orderByDesc('created_at')->orderByDesc('id')->get()
                ->map(fn (VehicleModel $model) => [
                    'id' => $model->id,
                    'brand_id' => $model->brand_id,
                    'brand_name' => $model->brand?->name ?? '—',
                    'name' => $model->name,
                    'code' => $model->code,
                    'description' => $model->description,
                    'status' => $model->status,
                    'created_at' => $model->created_at?->format('d/m/Y'),
                    'created_at_sort' => $model->created_at?->format('Y-m-d H:i:s'),
                    'updated_at' => $model->updated_at?->format('d/m/Y'),
                    'updated_at_sort' => $model->updated_at?->format('Y-m-d H:i:s'),
                    'created_at_full' => $model->created_at?->format('d/m/Y H:i'),
                    'updated_at_full' => $model->updated_at?->format('d/m/Y H:i'),
                ]);

            return response()->json(['data' => $models]);
        }

        $brands = Brand::active()->orderBy('name')->get(['id', 'name']);

        return view('admin.vehicle-models.index', compact('brands'));
    }

    public function store(VehicleModelRequest $request): JsonResponse|RedirectResponse
    {
        $model = VehicleModel::create($request->validated());

        return $this->respond($request, 'Modelo registrado correctamente.', $model);
    }

    public function update(VehicleModelRequest $request, VehicleModel $vehicleModel): JsonResponse|RedirectResponse
    {
        $vehicleModel->update($request->validated());

        return $this->respond($request, 'Modelo actualizado correctamente.', $vehicleModel->fresh());
    }

    /**
     * Baja lógica: activa o desactiva el modelo sin borrar el registro,
     * para conservar los vehículos históricos que lo usan.
     */
    public function toggleStatus(Request $request, VehicleModel $vehicleModel): JsonResponse|RedirectResponse
    {
        if ($vehicleModel->isActive()) {
            // TODO (módulo Vehículos): bloquear si tiene vehículos activos asociados.
            $vehicleModel->update(['status' => VehicleModel::STATUS_INACTIVE]);
            $message = 'Modelo desactivado.';
        } else {
            $duplicatedCode = VehicleModel::active()
                ->where('code', $vehicleModel->code)
                ->whereKeyNot($vehicleModel->getKey())
                ->exists();

            $duplicatedName = VehicleModel::active()
                ->where('brand_id', $vehicleModel->brand_id)
                ->where('name', $vehicleModel->name)
                ->whereKeyNot($vehicleModel->getKey())
                ->exists();

            if ($duplicatedCode || $duplicatedName) {
                $reason = $duplicatedCode ? 'el código' : 'el nombre dentro de esa marca';

                return $this->respond(
                    $request,
                    "No se puede activar: ya existe otro modelo activo con {$reason}.",
                    null,
                    success: false,
                    status: 422,
                );
            }

            $vehicleModel->update(['status' => VehicleModel::STATUS_ACTIVE]);
            $message = 'Modelo activado.';
        }

        return $this->respond($request, $message, $vehicleModel->fresh());
    }

    private function respond(
        Request $request,
        string $message,
        ?VehicleModel $vehicleModel,
        bool $success = true,
        int $status = 200,
    ): JsonResponse|RedirectResponse {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
                'data' => $vehicleModel,
            ], $status);
        }

        return redirect()->route('admin.vehicle-models.index')
            ->with($success ? 'success' : 'error', $message);
    }
}
