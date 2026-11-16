<?php

namespace App\Http\Controllers\Api\Citizen;

use App\Http\Controllers\Controller;
use App\Models\Citizen;
use App\Models\Zone;
use App\Support\CitizenOperationPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Registro, acceso y perfil del ciudadano (Avance 09, pantalla 1 y Perfil).
 */
class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'dni' => ['required', 'digits:8', 'unique:citizens,dni'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:citizens,email'],
            'password' => ['required', 'string', Password::min(8)],
            'zone_id' => ['nullable', Rule::exists('zones', 'id')->where('status', Zone::STATUS_ACTIVE)],
            'device_name' => ['nullable', 'string', 'max:100'],
        ], [
            'dni.digits' => 'El DNI debe tener 8 dígitos.',
            'dni.unique' => 'Ya existe una cuenta con ese DNI.',
            'email.unique' => 'Ya existe una cuenta con ese correo.',
            'zone_id.exists' => 'La zona seleccionada no está disponible.',
        ]);

        $citizen = Citizen::create([
            'dni' => $data['dni'],
            'first_name' => trim($data['first_name']),
            'last_name' => trim($data['last_name']),
            'email' => mb_strtolower(trim($data['email'])),
            'password' => $data['password'],
            'zone_id' => $data['zone_id'] ?? null,
        ]);

        return response()->json([
            'token' => $citizen->createToken($data['device_name'] ?? 'rsu-ciudadano')->plainTextToken,
            'citizen' => CitizenOperationPresenter::citizen($citizen),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $citizen = Citizen::where('email', mb_strtolower(trim($data['email'])))->first();

        if (! $citizen || ! Hash::check($data['password'], $citizen->password)) {
            throw ValidationException::withMessages(['email' => 'Correo o contraseña incorrectos.']);
        }

        if (! $citizen->status) {
            throw ValidationException::withMessages(['email' => 'Tu cuenta está desactivada.']);
        }

        return response()->json([
            'token' => $citizen->createToken($data['device_name'] ?? 'rsu-ciudadano')->plainTextToken,
            'citizen' => CitizenOperationPresenter::citizen($citizen),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(CitizenOperationPresenter::citizen($request->user()));
    }

    /** Pantalla 2: "Seleccionar esta zona". */
    public function updateZone(Request $request): JsonResponse
    {
        $data = $request->validate([
            'zone_id' => ['required', Rule::exists('zones', 'id')->where('status', Zone::STATUS_ACTIVE)],
        ], ['zone_id.exists' => 'La zona seleccionada no está disponible.']);

        /** @var Citizen $citizen */
        $citizen = $request->user();
        $citizen->update(['zone_id' => $data['zone_id']]);

        return response()->json(CitizenOperationPresenter::citizen($citizen->fresh()));
    }
}
