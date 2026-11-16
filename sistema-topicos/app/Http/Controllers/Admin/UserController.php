<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use App\Models\UserType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Gestión de usuarios del sistema (Avance 07). Mismo patrón que Vehículos:
 * listado por AJAX (AdminCrud.initListing), modal genérico async y baja lógica.
 */
class UserController extends Controller
{
    /** Disco y carpeta de las fotos de perfil (la misma columna profile_photo_path de Jetstream). */
    private const PHOTO_DISK = 'public';

    private const PHOTO_FOLDER = 'profile-photos';

    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $users = User::with('userType:id,name,full_access,status')
                ->withCount('permissions')
                ->orderByDesc('updated_at')->orderByDesc('id')->get()
                ->map(fn (User $user) => $this->toArray($user));

            return response()->json(['data' => $users]);
        }

        return view('admin.users.index', [
            'types' => UserType::active()->orderByDesc('full_access')->orderBy('name')->get(['id', 'name', 'full_access']),
        ]);
    }

    public function store(UserRequest $request): JsonResponse|RedirectResponse
    {
        $data = $request->safe()->except('photo');

        $user = new User($data);
        // Creado por un administrador: no necesita verificar su correo.
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->storePhoto($request, $user);

        // Perfil: el usuario arranca con los permisos por defecto de su tipo.
        $user->applyTypePermissions();

        return $this->respond($request, 'Usuario registrado correctamente.', $user);
    }

    public function update(UserRequest $request, User $user): JsonResponse|RedirectResponse
    {
        $data = $request->safe()->except('photo');

        if (empty($data['password'])) {
            // Sin contraseña nueva: se conserva la actual.
            unset($data['password']);
        }

        $this->ensureNotSelfLockout($request, $user, (int) $data['status'], (int) $data['user_type_id']);
        $this->ensureAnotherFullAccessUser($user, (int) $data['status'], (int) $data['user_type_id']);

        $typeChanged = (int) $user->user_type_id !== (int) $data['user_type_id'];

        $user->update($data);

        // Al cambiar de tipo se cargan los permisos del nuevo perfil (los personalizados se pierden).
        if ($typeChanged) {
            $user->load('userType')->applyTypePermissions();
        }

        // Reemplaza la foto anterior; sin archivo nuevo se conserva la que tenía.
        $this->storePhoto($request, $user);

        return $this->respond(
            $request,
            $typeChanged
                ? 'Usuario actualizado. Se cargaron los permisos del tipo '.$user->userType?->name.'.'
                : 'Usuario actualizado correctamente.',
            $user->fresh(),
        );
    }

    /**
     * Baja lógica: un usuario inactivo no puede iniciar sesión y, si estaba conectado,
     * sale en su siguiente acción. Se conserva su historial (cambios, incidencias...).
     */
    public function toggleStatus(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $newStatus = $user->isActive() ? User::STATUS_INACTIVE : User::STATUS_ACTIVE;

        try {
            $this->ensureNotSelfLockout($request, $user, $newStatus, (int) $user->user_type_id);
            $this->ensureAnotherFullAccessUser($user, $newStatus, (int) $user->user_type_id);
        } catch (ValidationException $e) {
            return $this->respond($request, collect($e->errors())->flatten()->first(), null, success: false, status: 422);
        }

        $user->update(['status' => $newStatus]);

        return $this->respond(
            $request,
            $newStatus === User::STATUS_ACTIVE ? 'Usuario activado.' : 'Usuario desactivado.',
            $user->fresh(),
        );
    }

    /**
     * Eliminación física. Sus registros de historial (cambios de programación, incidencias)
     * se conservan sin autor (FK con nullOnDelete). Para conservarlo, usa la baja lógica.
     */
    public function destroy(Request $request, User $user): JsonResponse|RedirectResponse
    {
        if ($request->user()->is($user)) {
            return $this->respond($request, 'No puedes eliminar tu propio usuario.', null, success: false, status: 422);
        }

        try {
            $this->ensureAnotherFullAccessUser($user, User::STATUS_INACTIVE, null);
        } catch (ValidationException $e) {
            return $this->respond($request, collect($e->errors())->flatten()->first(), null, success: false, status: 422);
        }

        $photo = $user->profile_photo_path;
        $user->delete();

        if ($photo) {
            Storage::disk(self::PHOTO_DISK)->delete($photo);
        }

        return $this->respond($request, 'Usuario eliminado correctamente.', null);
    }

    /** Guarda la foto nueva (si se envió) y borra la anterior del disco. */
    private function storePhoto(Request $request, User $user): void
    {
        if (! $request->hasFile('photo')) {
            return;
        }

        $previous = $user->profile_photo_path;
        $user->forceFill([
            'profile_photo_path' => $request->file('photo')->store(self::PHOTO_FOLDER, self::PHOTO_DISK),
        ])->save();

        if ($previous) {
            Storage::disk(self::PHOTO_DISK)->delete($previous);
        }
    }

    /** No se puede desactivar ni quitarse el acceso total a uno mismo desde aquí. */
    private function ensureNotSelfLockout(Request $request, User $user, int $newStatus, int $newTypeId): void
    {
        if (! $request->user()->is($user)) {
            return;
        }

        if ($newStatus !== User::STATUS_ACTIVE) {
            throw ValidationException::withMessages(['status' => 'No puedes desactivar tu propio usuario.']);
        }

        if ($user->hasFullAccess() && ! UserType::whereKey($newTypeId)->value('full_access')) {
            throw ValidationException::withMessages(['user_type_id' => 'No puedes quitarte el acceso total a ti mismo.']);
        }
    }

    /** Siempre debe quedar al menos un usuario activo con acceso total (Administrador). */
    private function ensureAnotherFullAccessUser(User $user, int $newStatus, ?int $newTypeId): void
    {
        if (! $user->hasFullAccess() || ! $user->isActive()) {
            return;
        }

        $keepsFullAccess = $newStatus === User::STATUS_ACTIVE
            && $newTypeId !== null
            && UserType::whereKey($newTypeId)->value('full_access');

        if ($keepsFullAccess) {
            return;
        }

        $others = User::active()->whereKeyNot($user->id)
            ->whereHas('userType', fn ($types) => $types->active()->where('full_access', true))
            ->exists();

        if (! $others) {
            throw ValidationException::withMessages([
                'user_type_id' => 'Debe quedar al menos un administrador activo en el sistema.',
            ]);
        }
    }

    private function toArray(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'last_name' => $user->last_name,
            'full_name' => $user->fullName(),
            'dni' => $user->dni,
            'birth_date' => $user->birth_date?->format('Y-m-d'),
            'birth_date_display' => $user->birth_date?->format('d/m/Y'),
            'email' => $user->email,
            'phone' => $user->phone,
            'address' => $user->address,
            'user_type_id' => $user->user_type_id,
            'user_type_name' => $user->userType?->name,
            'full_access' => $user->hasFullAccess(),
            'permissions_count' => $user->permissions_count ?? $user->permissions()->count(),
            'status' => (int) ($user->status ?? User::STATUS_ACTIVE),
            // asset() arma la URL con la dirección con la que se abrió la página (localhost, 127.0.0.1
            // o la IP de la PC). Storage::url() usaba APP_URL fijo y la foto no cargaba con otra dirección.
            'photo_url' => $user->profile_photo_path
                ? asset('storage/'.$user->profile_photo_path)
                : null,
            'permissions_url' => route('admin.users.permissions.edit', $user),
            'created_at_full' => $user->created_at?->format('d/m/Y H:i'),
            'updated_at' => $user->updated_at?->format('d/m/Y'),
            'updated_at_time' => $user->updated_at?->format('H:i'),
            'updated_at_sort' => $user->updated_at?->format('Y-m-d H:i:s'),
            'updated_at_full' => $user->updated_at?->format('d/m/Y H:i'),
        ];
    }

    private function respond(
        Request $request,
        string $message,
        ?User $user,
        bool $success = true,
        int $status = 200,
    ): JsonResponse|RedirectResponse {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
                'data' => $user ? $this->toArray($user->load('userType')) : null,
            ], $status);
        }

        return redirect()->route('admin.users.index')
            ->with($success ? 'success' : 'error', $message);
    }
}
