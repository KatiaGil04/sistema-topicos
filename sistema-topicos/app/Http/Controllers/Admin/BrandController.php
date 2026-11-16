<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BrandRequest;
use App\Models\Brand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $brands = Brand::orderByDesc('created_at')->orderByDesc('id')->get()
                ->map(fn (Brand $brand) => [
                    'id' => $brand->id,
                    'name' => $brand->name,
                    'description' => $brand->description,
                    'logo' => $brand->logo,
                    'logo_url' => $brand->logo ? Storage::disk('public')->url($brand->logo) : null,
                    'status' => $brand->status,
                    'created_at' => $brand->created_at?->format('d/m/Y'),
                    'created_at_sort' => $brand->created_at?->format('Y-m-d H:i:s'),
                    'updated_at' => $brand->updated_at?->format('d/m/Y'),
                    'updated_at_sort' => $brand->updated_at?->format('Y-m-d H:i:s'),
                    'created_at_full' => $brand->created_at?->format('d/m/Y H:i'),
                    'updated_at_full' => $brand->updated_at?->format('d/m/Y H:i'),
                ]);

            return response()->json(['data' => $brands]);
        }

        return view('admin.brands.index');
    }

    public function store(BrandRequest $request): JsonResponse|RedirectResponse
    {
        $data = $request->validated();
        $data['logo'] = $this->storeLogo($request);

        $brand = Brand::create($data);

        return $this->respond($request, 'Marca registrada correctamente.', $brand);
    }

    public function update(BrandRequest $request, Brand $brand): JsonResponse|RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('logo')) {
            $this->deleteLogo($brand);
            $data['logo'] = $this->storeLogo($request);
        } else {
            // Sin archivo nuevo: se conserva el logo que ya tenía (nunca se borra por omisión).
            unset($data['logo']);
        }

        $brand->update($data);

        return $this->respond($request, 'Marca actualizada correctamente.', $brand->fresh());
    }

    /**
     * Baja lógica: activa o desactiva la marca sin borrar el registro ni su logo,
     * para conservar los vehículos históricos que la usan.
     */
    public function toggleStatus(Request $request, Brand $brand): JsonResponse|RedirectResponse
    {
        if ($brand->isActive()) {
            // TODO (módulo Vehículos): bloquear si tiene modelos o vehículos activos asociados.
            $brand->update(['status' => Brand::STATUS_INACTIVE]);
            $message = 'Marca desactivada.';
        } else {
            $duplicated = Brand::active()
                ->where('name', $brand->name)
                ->whereKeyNot($brand->getKey())
                ->exists();

            if ($duplicated) {
                return $this->respond(
                    $request,
                    'No se puede activar: ya existe una marca activa con el mismo nombre.',
                    null,
                    success: false,
                    status: 422,
                );
            }

            $brand->update(['status' => Brand::STATUS_ACTIVE]);
            $message = 'Marca activada.';
        }

        return $this->respond($request, $message, $brand->fresh());
    }

    private function storeLogo(Request $request): ?string
    {
        if (! $request->hasFile('logo')) {
            return null;
        }

        return $request->file('logo')->store('brand_logos', 'public');
    }

    private function deleteLogo(Brand $brand): void
    {
        if ($brand->logo) {
            Storage::disk('public')->delete($brand->logo);
        }
    }

    /**
     * Eliminación física: borra el registro de la base de datos. Solo se permite si nada depende de él;
     * en caso contrario conviene usar la baja lógica (desactivar), que conserva el historial.
     */
    public function destroy(Request $request, Brand $brand): JsonResponse|RedirectResponse
    {
        if ($brand->models()->exists()) {
            return $this->respond(
                $request,
                'No se puede eliminar: la marca tiene modelos registrados. Elimina o reasigna los modelos primero, o desactívala.',
                null,
                success: false,
                status: 422,
            );
        }

        if ($brand->vehicles()->exists()) {
            return $this->respond(
                $request,
                'No se puede eliminar: hay vehículos de esta marca. Puedes desactivarla en su lugar.',
                null,
                success: false,
                status: 422,
            );
        }

        $brand->delete();
        $this->deleteLogo($brand);

        return $this->respond($request, 'Marca eliminada correctamente.', null);
    }

    private function respond(
        Request $request,
        string $message,
        ?Brand $brand,
        bool $success = true,
        int $status = 200,
    ): JsonResponse|RedirectResponse {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
                'data' => $brand,
            ], $status);
        }

        return redirect()->route('admin.brands.index')
            ->with($success ? 'success' : 'error', $message);
    }
}
