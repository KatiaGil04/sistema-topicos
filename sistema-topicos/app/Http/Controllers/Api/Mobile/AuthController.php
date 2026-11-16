<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Operation;
use App\Models\Personnel;
use App\Models\PersonnelType;
use App\Models\User;
use App\Support\MobileOperationPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Acceso de la app móvil del conductor (Avance 08). Entra con el correo y la contraseña
 * del módulo de Personal, o con su usuario del panel si el DNI coincide (ver authenticate()).
 */
class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ], [], ['email' => 'correo', 'password' => 'contraseña']);

        $personnel = $this->authenticate($data['email'], $data['password']);

        $token = $personnel->createToken($data['device_name'] ?? 'rsu-conductor')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $this->driver($personnel),
        ]);
    }

    /**
     * Acepta dos tipos de cuenta y siempre devuelve el registro de Personal del conductor:
     *  1. Correo y contraseña del módulo Gestión de personal (tabla personnels).
     *  2. Correo y contraseña de un usuario del panel (Gestión de usuarios) cuyo DNI
     *     corresponde a un personal de tipo Conductor.
     */
    private function authenticate(string $email, string $password): Personnel
    {
        $personnel = Personnel::with('personnelType')->where('email', $email)->first();

        if ($personnel && Hash::check($password, $personnel->password)) {
            return $this->ensureActiveDriver($personnel);
        }

        $user = User::where('email', $email)->first();

        if ($user && Hash::check($password, $user->password)) {
            if ((int) ($user->status ?? User::STATUS_ACTIVE) !== User::STATUS_ACTIVE) {
                throw ValidationException::withMessages(['email' => 'Tu usuario está desactivado. Comunícate con el administrador.']);
            }

            $linked = $user->dni
                ? Personnel::with('personnelType')->where('dni', $user->dni)->first()
                : null;

            if (! $linked) {
                throw ValidationException::withMessages(['email' => $user->dni
                    ? "Tu usuario del panel (DNI {$user->dni}) no está registrado en Gestión de personal. Regístralo allí como Conductor con el mismo DNI."
                    : 'Tu usuario del panel no tiene DNI. Agrégale el DNI en Gestión de usuarios y regístralo en Gestión de personal como Conductor.']);
            }

            return $this->ensureActiveDriver($linked);
        }

        throw ValidationException::withMessages(['email' => 'Usuario o contraseña incorrectos.']);
    }

    private function ensureActiveDriver(Personnel $personnel): Personnel
    {
        if (! $personnel->isActive()) {
            throw ValidationException::withMessages(['email' => 'Tu registro en Gestión de personal está inactivo. Comunícate con el administrador.']);
        }

        if (mb_strtolower((string) $personnel->personnelType?->name) !== mb_strtolower(PersonnelType::DRIVER_NAME)) {
            throw ValidationException::withMessages(['email' => 'Solo el personal con función Conductor puede usar esta aplicación (tu función: '.($personnel->personnelType?->name ?? 'sin función').').']);
        }

        return $personnel;
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->noContent();
    }

    /** Perfil del conductor: datos personales, licencia, contrato vigente y resumen de recorridos. */
    public function me(Request $request): JsonResponse
    {
        /** @var Personnel $personnel */
        $personnel = $request->user()->load(['personnelType', 'driverProfile']);

        $license = $personnel->driverProfile;
        $contract = $personnel->contracts()->with('contractType')
            ->active()
            ->latest('start_date')
            ->first();

        $routes = MobileOperationPresenter::forDriver($personnel)->where('status', Operation::STATUS_FINISHED);

        return response()->json($this->driver($personnel) + [
            'first_name' => $personnel->first_name,
            'last_name' => $personnel->last_name,
            'phone' => $personnel->phone,
            'address' => $personnel->address,
            'birth_date' => $personnel->birth_date?->toDateString(),
            'personnel_type' => $personnel->personnelType?->name,
            'license' => $license ? [
                'number' => $license->license_number,
                'category' => $license->license_category,
                'issue_date' => $license->license_issue_date?->toDateString(),
                'expiration_date' => $license->license_expiration_date?->toDateString(),
                'expired' => $license->license_expiration_date?->isPast() ?? false,
            ] : null,
            'contract' => $contract ? [
                'type' => $contract->contractType?->name,
                'start_date' => $contract->start_date?->toDateString(),
                'end_date' => $contract->end_date?->toDateString(),
            ] : null,
            'stats' => [
                'completed_routes' => (clone $routes)->count(),
                'completed_this_month' => (clone $routes)->whereBetween('date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->count(),
                'upcoming_schedules' => MobileOperationPresenter::forDriver($personnel)
                    ->whereDate('date', '>=', today())
                    ->whereIn('status', [Operation::STATUS_SCHEDULED, Operation::STATUS_RESCHEDULED])
                    ->count(),
            ],
        ]);
    }

    private function driver(Personnel $personnel): array
    {
        return [
            'id' => $personnel->id,
            'name' => MobileOperationPresenter::fullName($personnel),
            'dni' => $personnel->dni,
            'email' => $personnel->email,
            'photo_url' => $personnel->photo_url,
        ];
    }
}
