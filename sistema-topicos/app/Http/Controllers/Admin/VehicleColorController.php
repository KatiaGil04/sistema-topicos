<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VehicleColorRequest;
use App\Models\VehicleColor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleColorController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $colors = VehicleColor::orderByDesc('created_at')->orderByDesc('id')->get()
                ->map(fn (VehicleColor $vehicleColor) => [
                    'id' => $vehicleColor->id,
                    'name' => $vehicleColor->name,
                    'rgb_code' => $vehicleColor->rgb_code,
                    'description' => $vehicleColor->description,
                    'status' => $vehicleColor->status,
                    'created_at' => $vehicleColor->created_at?->format('d/m/Y'),
                    'created_at_sort' => $vehicleColor->created_at?->format('Y-m-d H:i:s'),
                    'updated_at' => $vehicleColor->updated_at?->format('d/m/Y'),
                    'updated_at_sort' => $vehicleColor->updated_at?->format('Y-m-d H:i:s'),
                    'updated_at_full' => $vehicleColor->updated_at?->format('d/m/Y H:i'),
                    'created_at_full' => $vehicleColor->created_at?->format('d/m/Y H:i'),
                ]);

            return response()->json(['data' => $colors]);
        }

        return view('admin.vehicle-colors.index');
    }

    public function store(VehicleColorRequest $request): JsonResponse|RedirectResponse
    {
        $vehicleColor = VehicleColor::create($request->validated());

        return $this->respond($request, 'Color registrado correctamente.', $vehicleColor);
    }

    public function update(VehicleColorRequest $request, VehicleColor $vehicleColor): JsonResponse|RedirectResponse
    {
        $vehicleColor->update($request->validated());

        return $this->respond($request, 'Color actualizado correctamente.', $vehicleColor->fresh());
    }

    /**
     * Baja lógica: activa o desactiva el color sin borrar el registro,
     * para conservar los vehículos históricos que lo usan.
     */
    public function toggleStatus(Request $request, VehicleColor $vehicleColor): JsonResponse|RedirectResponse
    {
        if ($vehicleColor->isActive()) {
            // TODO (módulo Vehículos): bloquear si tiene vehículos activos con este color.
            $vehicleColor->update(['status' => VehicleColor::STATUS_INACTIVE]);
            $message = 'Color desactivado.';
        } else {
            $duplicated = VehicleColor::active()
                ->where('name', $vehicleColor->name)
                ->whereKeyNot($vehicleColor->getKey())
                ->exists();

            if ($duplicated) {
                return $this->respond(
                    $request,
                    'No se puede activar: ya existe un color activo con el mismo nombre.',
                    null,
                    success: false,
                    status: 422,
                );
            }

            $vehicleColor->update(['status' => VehicleColor::STATUS_ACTIVE]);
            $message = 'Color activado.';
        }

        return $this->respond($request, $message, $vehicleColor->fresh());
    }

    /**
     * Eliminación física: borra el registro de la base de datos. Solo se permite si nada depende de él;
     * en caso contrario conviene usar la baja lógica (desactivar), que conserva el historial.
     */
    public function destroy(Request $request, VehicleColor $vehicleColor): JsonResponse|RedirectResponse
    {
        if ($vehicleColor->vehicles()->exists()) {
            return $this->respond(
                $request,
                'No se puede eliminar: hay vehículos que usan este color. Puedes desactivarlo en su lugar.',
                null,
                success: false,
                status: 422,
            );
        }

        $vehicleColor->delete();

        return $this->respond($request, 'Color eliminado correctamente.', null);
    }

    private function respond(
        Request $request,
        string $message,
        ?VehicleColor $vehicleColor,
        bool $success = true,
        int $status = 200,
    ): JsonResponse|RedirectResponse {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
                'data' => $vehicleColor,
            ], $status);
        }

        return redirect()->route('admin.vehicle-colors.index')
            ->with($success ? 'success' : 'error', $message);
    }
}
