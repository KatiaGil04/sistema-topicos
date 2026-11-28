<?php

namespace App\Http\Requests\Admin;

use App\Models\Personnel;
use App\Models\User;
use App\Models\UserType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public const MIN_AGE = 18;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => $this->filled('email') ? mb_strtolower(trim((string) $this->input('email'))) : $this->input('email'),
            'dni' => $this->filled('dni') ? trim((string) $this->input('dni')) : $this->input('dni'),
        ]);
    }

    public function rules(): array
    {
        $userId = $this->route('user')?->id;
        $isCreate = $userId === null;

        return [
            'name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'dni' => ['required', 'digits:8', Rule::unique('users', 'dni')->ignore($userId)],
            'birth_date' => ['required', 'date', 'before_or_equal:'.now()->subYears(self::MIN_AGE)->toDateString()],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId), $this->emailNotUsedByPersonnel()],
            'phone' => ['nullable', 'regex:/^9\d{8}$/'],
            'user_type_id' => ['required', 'integer', Rule::exists('user_types', 'id')->where('status', UserType::STATUS_ACTIVE)],
            'address' => ['required', 'string', 'max:255'],
            'password' => [$isCreate ? 'required' : 'nullable', 'string', 'min:8', 'max:100'],
            'status' => ['required', Rule::in([User::STATUS_ACTIVE, User::STATUS_INACTIVE])],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    private function emailNotUsedByPersonnel(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            if (Personnel::where('email', $value)->exists()) {
                $fail('Este correo ya está registrado por un miembro del personal.');
            }
        };
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Los nombres son obligatorios.',
            'name.max' => 'Los nombres no pueden superar los :max caracteres.',
            'last_name.required' => 'Los apellidos son obligatorios.',
            'last_name.max' => 'Los apellidos no pueden superar los :max caracteres.',
            'dni.required' => 'El DNI es obligatorio.',
            'dni.digits' => 'El DNI debe tener 8 dígitos.',
            'dni.unique' => 'Ya existe un usuario con ese DNI.',
            'birth_date.required' => 'La fecha de nacimiento es obligatoria.',
            'birth_date.date' => 'La fecha de nacimiento no es válida.',
            'birth_date.before_or_equal' => 'El usuario debe ser mayor de edad.',
            'email.required' => 'El email es obligatorio.',
            'email.email' => 'Ingresa un email válido.',
            'email.unique' => 'Ya existe un usuario con ese email.',
            'phone.regex' => 'El teléfono debe tener 9 dígitos y empezar con 9.',
            'user_type_id.required' => 'Selecciona el tipo de usuario.',
            'user_type_id.exists' => 'Selecciona un tipo de usuario activo.',
            'address.required' => 'La dirección es obligatoria.',
            'address.max' => 'La dirección no puede superar los :max caracteres.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.min' => 'La contraseña debe tener al menos :min caracteres.',
            'status.required' => 'Selecciona el estado del usuario.',
            'status.in' => 'El estado seleccionado no es válido.',
            'photo.image' => 'La foto debe ser una imagen.',
            'photo.mimes' => 'La foto debe ser JPG, PNG o WEBP.',
            'photo.max' => 'La foto no puede superar los 2 MB.',
        ];
    }
}
