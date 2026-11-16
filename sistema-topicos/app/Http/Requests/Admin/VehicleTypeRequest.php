<?php

namespace App\Http\Requests\Admin;

use App\Models\VehicleType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VehicleTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->name)) {
            $this->merge(['name' => trim($this->name)]);
        }
    }

    public function rules(): array
    {
        $nameRules = ['required', 'string', 'max:100'];

        // Nombre único solo entre los registros activos: uno inactivo puede repetirse.
        if ((int) $this->input('status') === VehicleType::STATUS_ACTIVE) {
            $nameRules[] = Rule::unique('vehicletypes', 'name')
                ->where('status', VehicleType::STATUS_ACTIVE)
                ->ignore($this->route('vehicle_type')?->id);
        }

        return [
            'name' => $nameRules,
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in([VehicleType::STATUS_ACTIVE, VehicleType::STATUS_INACTIVE])],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'El nombre es obligatorio.',
            'name.max' => 'El nombre no puede superar los :max caracteres.',
            'name.unique' => 'Ya existe un tipo de vehículo activo con ese nombre.',
            'description.max' => 'La descripción no puede superar los :max caracteres.',
            'status.required' => 'Selecciona el estado del registro.',
            'status.in' => 'El estado seleccionado no es válido.',
        ];
    }
}
