<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\UserType;
use App\Support\PermissionRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Permisos por defecto de un tipo de usuario.
 *
 * Son una PLANTILLA: se copian al usuario cuando se le asigna el tipo (al crearlo o al
 * cambiarle el tipo). Guardar aquí NO modifica a los usuarios que ya tienen el tipo,
 * así se respetan los permisos que se les personalizaron. Para traer los nuevos permisos
 * a un usuario existente, en su pantalla de permisos está el botón "Permisos del tipo".
 */
class UserTypePermissionController extends Controller
{
    public function edit(UserType $userType): View
    {
        $locked = (bool) $userType->full_access;

        return view('admin.user-types.permissions', [
            'type' => $userType,
            'modules' => UserPermissionController::permissionModules(),
            'locked' => $locked,
            'selected' => $locked ? PermissionRegistry::names() : $userType->permissions()->pluck('name')->all(),
            'usersCount' => $userType->users()->count(),
        ]);
    }

    public function update(Request $request, UserType $userType): JsonResponse|RedirectResponse
    {
        if ($userType->full_access) {
            $message = 'El tipo '.$userType->name.' tiene acceso total: sus permisos no se editan.';

            return $request->wantsJson() || $request->ajax()
                ? response()->json(['success' => false, 'message' => $message], 422)
                : redirect()->route('admin.user-types.index')->withErrors(['permissions' => $message]);
        }

        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(PermissionRegistry::names())],
        ], [
            'permissions.*.in' => 'Uno de los permisos seleccionados no existe.',
        ]);

        $ids = Permission::whereIn('name', $data['permissions'] ?? [])->pluck('id');
        $userType->permissions()->sync($ids);
        $userType->touch();

        $users = $userType->users()->count();
        $message = 'Permisos del tipo '.$userType->name.' guardados. Se aplicarán a los usuarios a los que asignes este tipo desde ahora.'
            .($users > 0 ? " Los {$users} usuario(s) que ya lo tienen conservan sus permisos actuales." : '');

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $message, 'data' => ['count' => $ids->count()]]);
        }

        return redirect()->route('admin.user-types.index')->with('success', $message);
    }
}
