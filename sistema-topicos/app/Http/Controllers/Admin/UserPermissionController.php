<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\User;
use App\Support\PermissionRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pantalla "Permisos de Usuario" (Avance 07): marca qué acciones puede hacer cada usuario.
 * Los usuarios con tipo de acceso total (Administrador) pueden todo aunque no tengan nada marcado.
 */
class UserPermissionController extends Controller
{
    public function edit(User $user): View
    {
        $user->load('userType');
        $locked = $user->hasFullAccess();

        return view('admin.users.permissions', [
            'user' => $user,
            'modules' => self::permissionModules(),
            // Administrador: bloqueado y todo marcado, porque siempre tiene acceso completo.
            'locked' => $locked,
            'selected' => $locked ? PermissionRegistry::names() : $user->permissions()->pluck('name')->all(),
            'typeDefaults' => $user->userType?->permissions()->pluck('name')->all() ?? [],
        ]);
    }

    /**
     * Módulo → grupos → permisos, en el orden del catálogo y solo con permisos que existen en la BD.
     * También la usa la pantalla de permisos por tipo de usuario.
     */
    public static function permissionModules(): Collection
    {
        $permissions = Permission::orderBy('sort')->get()->keyBy('name');

        return collect(PermissionRegistry::MODULES)->map(fn (array $module) => [
            'name' => $module['module'],
            'icon' => $module['icon'],
            'groups' => collect($module['groups'])->map(fn (array $group) => [
                'label' => $group['label'],
                'icon' => $group['icon'],
                'permissions' => collect(PermissionRegistry::all())
                    ->where('group', $group['label'])
                    ->where('module', $module['module'])
                    ->map(fn (array $item) => $permissions->get($item['name']))
                    ->filter()
                    ->values(),
            ])->filter(fn (array $group) => $group['permissions']->isNotEmpty())->values(),
        ])->filter(fn (array $module) => $module['groups']->isNotEmpty())->values();
    }

    public function update(Request $request, User $user): JsonResponse|RedirectResponse
    {
        if ($user->hasFullAccess()) {
            $message = 'Este usuario es Administrador y siempre tiene acceso completo: sus permisos no se editan.';

            return $request->wantsJson() || $request->ajax()
                ? response()->json(['success' => false, 'message' => $message], 422)
                : redirect()->route('admin.users.index')->withErrors(['permissions' => $message]);
        }

        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(PermissionRegistry::names())],
        ], [
            'permissions.*.in' => 'Uno de los permisos seleccionados no existe.',
        ]);

        $ids = Permission::whereIn('name', $data['permissions'] ?? [])->pluck('id');
        $user->permissions()->sync($ids);
        $user->forgetCachedPermissions();
        $user->touch();

        $message = 'Permisos guardados correctamente.';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $message, 'data' => ['count' => $ids->count()]]);
        }

        return redirect()->route('admin.users.index')->with('success', $message);
    }
}
