<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UserType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Tipos de usuario (perfiles) y su información. Sus permisos por defecto se configuran en
 * UserTypePermissionController y se COPIAN al usuario cuando se le asigna el tipo
 * (User::applyTypePermissions): cambiar un tipo después no altera a quienes ya lo tienen.
 *
 * El tipo con acceso total (Administrador) está protegido: no se renombra, desactiva ni elimina,
 * porque el sistema lo busca por nombre y siempre debe existir.
 */
class UserTypeController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $types = UserType::withCount(['permissions', 'users'])
                ->orderByDesc('full_access')->orderBy('name')->get()
                ->map(fn (UserType $type) => $this->toArray($type));

            return response()->json(['data' => $types]);
        }

        return view('admin.user-types.index');
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $this->validated($request);

        $type = UserType::create($data + ['full_access' => false]);

        return $this->respond($request, 'Tipo de usuario registrado. Ahora configura sus permisos con el ícono de la llave.', $type);
    }

    public function update(Request $request, UserType $userType): JsonResponse|RedirectResponse
    {
        $data = $this->validated($request, $userType);

        if ($userType->full_access) {
            // Administrador: solo se edita la descripción.
            $data = ['description' => $data['description'] ?? $userType->description];
        }

        $userType->update($data);

        return $this->respond($request, 'Tipo de usuario actualizado correctamente.', $userType);
    }

    public function toggleStatus(Request $request, UserType $userType): JsonResponse|RedirectResponse
    {
        if ($userType->full_access) {
            return $this->respond($request, 'El tipo '.$userType->name.' tiene acceso total y no se puede desactivar.', null, false, 422);
        }

        $activate = (int) $userType->status !== UserType::STATUS_ACTIVE;
        $userType->update(['status' => $activate ? UserType::STATUS_ACTIVE : UserType::STATUS_INACTIVE]);

        return $this->respond(
            $request,
            $activate
                ? 'Tipo de usuario activado: ya se puede asignar a usuarios.'
                : 'Tipo de usuario desactivado: no se podrá asignar a usuarios nuevos. Quienes ya lo tienen conservan sus permisos.',
            $userType,
        );
    }

    public function destroy(Request $request, UserType $userType): JsonResponse|RedirectResponse
    {
        if ($userType->full_access) {
            return $this->respond($request, 'El tipo '.$userType->name.' tiene acceso total y no se puede eliminar.', null, false, 422);
        }

        $users = $userType->users()->count();
        if ($users > 0) {
            return $this->respond(
                $request,
                "No se puede eliminar: {$users} usuario(s) tienen este tipo. Cámbiales el tipo o desactívalo en su lugar.",
                null,
                false,
                422,
            );
        }

        $userType->delete();

        return $this->respond($request, 'Tipo de usuario eliminado correctamente.', null);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?UserType $type = null): array
    {
        return $request->validate([
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('user_types', 'name')->ignore($type?->id),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'required', Rule::in([UserType::STATUS_ACTIVE, UserType::STATUS_INACTIVE])],
        ], [
            'name.required' => 'Ingresa el nombre del tipo de usuario.',
            'name.unique' => 'Ya existe un tipo de usuario con ese nombre.',
        ]);
    }

    /** @return array<string, mixed> */
    private function toArray(UserType $type): array
    {
        $type->loadCount(['permissions', 'users']);

        return [
            'id' => $type->id,
            'name' => $type->name,
            'description' => $type->description,
            'full_access' => (bool) $type->full_access,
            'status' => (int) $type->status,
            'permissions_count' => $type->permissions_count,
            'users_count' => $type->users_count,
            'permissions_url' => route('admin.user-types.permissions.edit', $type),
            'created_at_full' => $type->created_at?->format('d/m/Y H:i'),
            'updated_at_full' => $type->updated_at?->format('d/m/Y H:i'),
            'updated_at_sort' => $type->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    private function respond(
        Request $request,
        string $message,
        ?UserType $type,
        bool $success = true,
        int $status = 200,
    ): JsonResponse|RedirectResponse {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
                'data' => $type ? $this->toArray($type->fresh()) : null,
            ], $status);
        }

        return redirect()->route('admin.user-types.index')
            ->with($success ? 'success' : 'error', $message);
    }
}
