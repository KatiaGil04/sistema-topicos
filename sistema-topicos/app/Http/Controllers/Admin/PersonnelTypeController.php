<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Personnel;
use App\Models\PersonnelType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PersonnelTypeController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $personnelTypes = PersonnelType::orderByDesc('created_at')->orderByDesc('id')->get()
                ->map(fn (PersonnelType $type) => [
                    'id' => $type->id,
                    'name' => $type->name,
                    'description' => $type->description,
                    'status' => $type->status,
                    'is_protected' => $type->is_protected,
                    'created_at' => $type->created_at?->format('d/m/Y'),
                    'created_at_sort' => $type->created_at?->format('Y-m-d H:i:s'),
                    'updated_at' => $type->updated_at?->format('d/m/Y'),
                    'updated_at_sort' => $type->updated_at?->format('Y-m-d H:i:s'),
                    'created_at_full' => $type->created_at?->format('d/m/Y H:i'),
                    'updated_at_full' => $type->updated_at?->format('d/m/Y H:i'),
                ]);

            return response()->json(['data' => $personnelTypes]);
        }

        return view('admin.personnel-types.index');
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:30|unique:personnel_types,name',
            'description' => 'nullable|max:50|string',
        ]);

        $personnelType = PersonnelType::create($data);

        return $this->respond($request, 'Tipo de personal registrado correctamente.', $personnelType);
    }

    public function update(Request $request, PersonnelType $personnelType): JsonResponse|RedirectResponse
    {
        if ($personnelType->is_protected) {
            return $this->protectedResponse($request);
        }

        $data = $request->validate([
            'name' => 'required|string|max:30|unique:personnel_types,name,'.$personnelType->id,
            'description' => 'nullable|max:50|string',
            'status' => 'required|in:'.PersonnelType::STATUS_ACTIVE.','.PersonnelType::STATUS_INACTIVE,
        ]);

        $personnelType->update($data);

        return $this->respond($request, 'Tipo de personal actualizado correctamente.', $personnelType->fresh());
    }

    public function toggleStatus(Request $request, PersonnelType $personnelType): JsonResponse|RedirectResponse
    {
        if ($personnelType->is_protected) {
            return $this->protectedResponse($request);
        }

        if ($personnelType->isActive()) {
            // Validar si hay personal activo usando este tipo antes de desactivarlo
            if ($personnelType->personnel()->where('status', Personnel::STATUS_ACTIVE)->exists()) {
                return $this->respond(
                    $request,
                    'No se puede desactivar: hay personal activo registrado con este tipo.',
                    null,
                    success: false,
                    status: 422,
                );
            }

            $personnelType->update(['status' => PersonnelType::STATUS_INACTIVE]);
            $message = 'Tipo de personal desactivado.';
        } else {
            $duplicated = PersonnelType::active()
                ->where('name', $personnelType->name)
                ->whereKeyNot($personnelType->getKey())
                ->exists();

            if ($duplicated) {
                return $this->respond(
                    $request,
                    'No se puede activar: ya existe un tipo de personal activo con el mismo nombre.',
                    null,
                    success: false,
                    status: 422,
                );
            }

            $personnelType->update(['status' => PersonnelType::STATUS_ACTIVE]);
            $message = 'Tipo de personal activado.';
        }

        return $this->respond($request, $message, $personnelType->fresh());
    }

    public function destroy(Request $request, PersonnelType $personnelType): JsonResponse|RedirectResponse
    {
        if ($personnelType->is_protected) {
            return $this->protectedResponse($request);
        }

        // Validación de integridad cuando esté listo el módulo Personnel
        if ($personnelType->personnel()->exists()) {
            return $this->respond(
                $request,
                'No se puede eliminar: existen registros de personal asociados a este tipo. Desactívalo en su lugar.',
                null,
                success: false,
                status: 422,
            );
        }

        $personnelType->delete();

        return $this->respond($request, 'Tipo de personal eliminado correctamente.', null);
    }

    /**
     * REGLA DE NEGOCIO: los tipos con is_protected = true (Conductor, Ayudante) no se pueden
     * modificar, desactivar ni eliminar desde la aplicación; solo desde base de datos.
     */
    private function protectedResponse(Request $request): JsonResponse|RedirectResponse
    {
        return $this->respond(
            $request,
            'Este tipo de personal está protegido y solo puede modificarse desde la base de datos.',
            null,
            success: false,
            status: 422,
        );
    }

    private function respond(
        Request $request,
        string $message,
        ?PersonnelType $personnelType,
        bool $success = true,
        int $status = 200,
    ): JsonResponse|RedirectResponse {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
                'data' => $personnelType,
            ], $status);
        }

        return redirect()->route('admin.personnel-types.index')
            ->with($success ? 'success' : 'error', $message);
    }
}
