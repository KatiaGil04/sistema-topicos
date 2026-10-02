<?php

namespace App\Http\Requests\Admin;

use App\Models\Color;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ColorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if (is_string($this->name)) {
            $merge['name'] = trim($this->name);
        }

        if (is_string($this->rgb_code)) {
            $merge['rgb_code'] = strtoupper(trim($this->rgb_code));
        }

        if ($merge) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        $nameRules = ['required', 'string', 'max:100'];

        if ((int) $this->input('status') === Color::STATUS_ACTIVE) {
            $nameRules[] = Rule::unique('vehiclecolors', 'name')
                ->where('status', Color::STATUS_ACTIVE)
                ->ignore($this->route('color')?->id);
        }

        return [
            'name' => $nameRules,
            // #RGB o #RRGGBB, como entrega el <input type="color"> del formulario.
            'rgb_code' => ['required', 'regex:/^#([0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})$/'],
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in([Color::STATUS_ACTIVE, Color::STATUS_INACTIVE])],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'El nombre es obligatorio.',
            'name.max' => 'El nombre no puede superar los :max caracteres.',
            'name.unique' => 'Ya existe un color activo con ese nombre.',
            'rgb_code.required' => 'Selecciona un color.',
            'rgb_code.regex' => 'El código debe ser un color hexadecimal válido, por ejemplo #104CAD.',
            'description.max' => 'La descripción no puede superar los :max caracteres.',
            'status.required' => 'Selecciona el estado del registro.',
            'status.in' => 'El estado seleccionado no es válido.',
        ];
    }
}
