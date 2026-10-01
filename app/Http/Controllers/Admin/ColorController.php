<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ColorRequest;
use App\Models\Color;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ColorController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $colors = Color::orderByDesc('created_at')->orderByDesc('id')->get()
                ->map(fn (Color $color) => [
                    'id' => $color->id,
                    'name' => $color->name,
                    'rgb_code' => $color->rgb_code,
                    'description' => $color->description,
                    'status' => $color->status,
                    'created_at' => $color->created_at?->format('d/m/Y'),
                    'created_at_sort' => $color->created_at?->format('Y-m-d H:i:s'),
                    'updated_at' => $color->updated_at?->format('d/m/Y'),
                    'updated_at_sort' => $color->updated_at?->format('Y-m-d H:i:s'),
                    'updated_at_full' => $color->updated_at?->format('d/m/Y H:i'),
                    'created_at_full' => $color->created_at?->format('d/m/Y H:i'),
                ]);

            return response()->json(['data' => $colors]);
        }

        return view('admin.colors.index');
    }

    public function store(ColorRequest $request): JsonResponse|RedirectResponse
    {
        $color = Color::create($request->validated());

        return $this->respond($request, 'Color registrado correctamente.', $color);
    }

    public function update(ColorRequest $request, Color $color): JsonResponse|RedirectResponse
    {
        $color->update($request->validated());

        return $this->respond($request, 'Color actualizado correctamente.', $color->fresh());
    }

    /**
     * Baja lógica: activa o desactiva el color sin borrar el registro,
     * para conservar los vehículos históricos que lo usan.
     */
    public function toggleStatus(Request $request, Color $color): JsonResponse|RedirectResponse
    {
        if ($color->isActive()) {
            // TODO (módulo Vehículos): bloquear si tiene vehículos activos con este color.
            $color->update(['status' => Color::STATUS_INACTIVE]);
            $message = 'Color desactivado.';
        } else {
            $duplicated = Color::active()
                ->where('name', $color->name)
                ->whereKeyNot($color->getKey())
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

            $color->update(['status' => Color::STATUS_ACTIVE]);
            $message = 'Color activado.';
        }

        return $this->respond($request, $message, $color->fresh());
    }

    private function respond(
        Request $request,
        string $message,
        ?Color $color,
        bool $success = true,
        int $status = 200,
    ): JsonResponse|RedirectResponse {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
                'data' => $color,
            ], $status);
        }

        return redirect()->route('admin.colors.index')
            ->with($success ? 'success' : 'error', $message);
    }
}
