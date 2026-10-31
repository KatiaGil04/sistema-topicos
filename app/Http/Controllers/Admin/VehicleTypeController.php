<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VehicleTypeRequest;
use App\Models\VehicleType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleTypeController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $vehicleTypes = VehicleType::orderByDesc('created_at')->orderByDesc('id')->get()
                ->map(fn (VehicleType $type) => [
                    'id' => $type->id,
                    'name' => $type->name,
                    'description' => $type->description,
                    'status' => $type->status,
                    'created_at' => $type->created_at?->format('d/m/Y'),
                    'created_at_sort' => $type->created_at?->format('Y-m-d H:i:s'),
                    'updated_at' => $type->updated_at?->format('d/m/Y'),
                    'updated_at_sort' => $type->updated_at?->format('Y-m-d H:i:s'),
                    'created_at_full' => $type->created_at?->format('d/m/Y H:i'),
                    'updated_at_full' => $type->updated_at?->format('d/m/Y H:i'),
                ]);

            return response()->json(['data' => $vehicleTypes]);
        }

        return view('admin.vehicle-types.index');
    }

    public function store(VehicleTypeRequest $request): JsonResponse|RedirectResponse
    {
        $vehicleType = VehicleType::create($request->validated());

        return $this->respond($request, 'Tipo de vehículo registrado correctamente.', $vehicleType);
    }

    public function update(VehicleTypeRequest $request, VehicleType $vehicleType): JsonResponse|RedirectResponse
    {
        $vehicleType->update($request->validated());

        return $this->respond($request, 'Tipo de vehículo actualizado correctamente.', $vehicleType->fresh());
    }

    /**
     * Baja lógica: activa o desactiva el tipo sin borrar el registro,
     * para conservar los vehículos históricos que lo usan.
     */
    public function toggleStatus(Request $request, VehicleType $vehicleType): JsonResponse|RedirectResponse
    {
        if ($vehicleType->isActive()) {
            // TODO (módulo Vehículos): bloquear si tiene vehículos activos asociados.
            $vehicleType->update(['status' => VehicleType::STATUS_INACTIVE]);
            $message = 'Tipo de vehículo desactivado.';
        } else {
            $duplicated = VehicleType::active()
                ->where('name', $vehicleType->name)
                ->whereKeyNot($vehicleType->getKey())
                ->exists();

            if ($duplicated) {
                return $this->respond(
                    $request,
                    'No se puede activar: ya existe un tipo activo con el mismo nombre.',
                    null,
                    success: false,
                    status: 422,
                );
            }

            $vehicleType->update(['status' => VehicleType::STATUS_ACTIVE]);
            $message = 'Tipo de vehículo activado.';
        }

        return $this->respond($request, $message, $vehicleType->fresh());
    }

    /**
     * Eliminación física: borra el registro de la base de datos. Solo se permite si nada depende de él;
     * en caso contrario conviene usar la baja lógica (desactivar), que conserva el historial.
     */
    public function destroy(Request $request, VehicleType $vehicleType): JsonResponse|RedirectResponse
    {
        if ($vehicleType->vehicles()->exists()) {
            return $this->respond(
                $request,
                'No se puede eliminar: hay vehículos de este tipo. Puedes desactivarlo en su lugar.',
                null,
                success: false,
                status: 422,
            );
        }

        $vehicleType->delete();

        return $this->respond($request, 'Tipo de vehículo eliminado correctamente.', null);
    }

    private function respond(
        Request $request,
        string $message,
        ?VehicleType $vehicleType,
        bool $success = true,
        int $status = 200,
    ): JsonResponse|RedirectResponse {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
                'data' => $vehicleType,
            ], $status);
        }

        return redirect()->route('admin.vehicle-types.index')
            ->with($success ? 'success' : 'error', $message);
    }
}
