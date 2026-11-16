<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BrandModelRequest;
use App\Models\Brand;
use App\Models\BrandModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BrandModelController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $models = BrandModel::with('brand:id,name')->orderByDesc('created_at')->orderByDesc('id')->get()
                ->map(fn (BrandModel $model) => [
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

        // $brands: para el formulario (cualquier marca activa, aunque aún no tenga modelos).
        // $filterBrands: para el filtro del listado (solo marcas que ya tienen modelos).
        $brands = Brand::active()->orderBy('name')->get(['id', 'name']);
        $filterBrands = Brand::whereHas('models')->orderBy('name')->get(['id', 'name']);

        return view('admin.brand-models.index', compact('brands', 'filterBrands'));
    }

    public function store(BrandModelRequest $request): JsonResponse|RedirectResponse
    {
        $model = BrandModel::create($request->validated());

        return $this->respond($request, 'Modelo registrado correctamente.', $model);
    }

    public function update(BrandModelRequest $request, BrandModel $brandModel): JsonResponse|RedirectResponse
    {
        $brandModel->update($request->validated());

        return $this->respond($request, 'Modelo actualizado correctamente.', $brandModel->fresh());
    }

    /**
     * Baja lógica: activa o desactiva el modelo sin borrar el registro,
     * para conservar los vehículos históricos que lo usan.
     */
    public function toggleStatus(Request $request, BrandModel $brandModel): JsonResponse|RedirectResponse
    {
        if ($brandModel->isActive()) {
            // TODO (módulo Vehículos): bloquear si tiene vehículos activos asociados.
            $brandModel->update(['status' => BrandModel::STATUS_INACTIVE]);
            $message = 'Modelo desactivado.';
        } else {
            $duplicatedCode = BrandModel::active()
                ->where('code', $brandModel->code)
                ->whereKeyNot($brandModel->getKey())
                ->exists();

            $duplicatedName = BrandModel::active()
                ->where('brand_id', $brandModel->brand_id)
                ->where('name', $brandModel->name)
                ->whereKeyNot($brandModel->getKey())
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

            $brandModel->update(['status' => BrandModel::STATUS_ACTIVE]);
            $message = 'Modelo activado.';
        }

        return $this->respond($request, $message, $brandModel->fresh());
    }

    /**
     * Eliminación física: borra el registro de la base de datos. Solo se permite si nada depende de él;
     * en caso contrario conviene usar la baja lógica (desactivar), que conserva el historial.
     */
    public function destroy(Request $request, BrandModel $brandModel): JsonResponse|RedirectResponse
    {
        if ($brandModel->vehicles()->exists()) {
            return $this->respond(
                $request,
                'No se puede eliminar: hay vehículos que usan este modelo. Puedes desactivarlo en su lugar.',
                null,
                success: false,
                status: 422,
            );
        }

        $brandModel->delete();

        return $this->respond($request, 'Modelo eliminado correctamente.', null);
    }

    private function respond(
        Request $request,
        string $message,
        ?BrandModel $brandModel,
        bool $success = true,
        int $status = 200,
    ): JsonResponse|RedirectResponse {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
                'data' => $brandModel,
            ], $status);
        }

        return redirect()->route('admin.brand-models.index')
            ->with($success ? 'success' : 'error', $message);
    }
}
