<?php

namespace App\Http\Requests\Admin;

use App\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VehicleRequest extends FormRequest
{
    // Formatos que exige la guía: XXXXXX, XX-XXXX o XXX-XXX (caracteres alfanuméricos).
    private const PLATE_REGEX = '/^[A-Z0-9]{6}$|^[A-Z0-9]{2}-[A-Z0-9]{4}$|^[A-Z0-9]{3}-[A-Z0-9]{3}$/';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        if (is_string($this->code)) {
            $merge['code'] = strtoupper(trim($this->code));
        }
        if (is_string($this->plate)) {
            $merge['plate'] = strtoupper(trim($this->plate));
        }
        if (is_string($this->name)) {
            $merge['name'] = trim($this->name);
        }
        if ($merge) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        $maxYear = (int) date('Y') + 1;

        $codeRules = ['required', 'string', 'max:50'];
        $plateRules = ['required', 'string', 'regex:'.self::PLATE_REGEX];

        if ((int) $this->input('status') === Vehicle::STATUS_ACTIVE) {
            $codeRules[] = Rule::unique('vehicles', 'code')
                ->where('status', Vehicle::STATUS_ACTIVE)
                ->ignore($this->route('vehicle')?->id);

            $plateRules[] = Rule::unique('vehicles', 'plate')
                ->where('status', Vehicle::STATUS_ACTIVE)
                ->ignore($this->route('vehicle')?->id);
        }

        return [
            'code' => $codeRules,
            'type_id' => ['required', 'integer', 'exists:vehicletypes,id'],
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
            'model_id' => [
                'required', 'integer',
                Rule::exists('brandmodels', 'id')->where('brand_id', $this->input('brand_id')),
            ],
            'color_id' => ['required', 'integer', 'exists:vehiclecolors,id'],
            'name' => ['required', 'string', 'max:100'],
            'plate' => $plateRules,
            'year' => ['required', 'integer', 'min:1990', 'max:'.$maxYear],
            'load_capacity' => ['required', 'numeric', 'min:0', 'max:9999.99'],
            'fuel_capacity_l' => ['required', 'numeric', 'min:0', 'max:9999.99'],
            'compaction_capacity_tn' => ['required', 'numeric', 'min:0', 'max:9999.99'],
            'occupant_capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in([Vehicle::STATUS_ACTIVE, Vehicle::STATUS_INACTIVE])],
        ];
    }

    public function messages(): array
    {
        $maxYear = (int) date('Y') + 1;

        return [
            'code.required' => 'El código es obligatorio.',
            'code.unique' => 'Ya existe un vehículo activo con ese código.',
            'type_id.required' => 'Selecciona el tipo de vehículo.',
            'type_id.exists' => 'El tipo seleccionado no es válido.',
            'brand_id.required' => 'Selecciona una marca.',
            'brand_id.exists' => 'La marca seleccionada no es válida.',
            'model_id.required' => 'Selecciona un modelo.',
            'model_id.exists' => 'El modelo debe pertenecer a la marca seleccionada.',
            'color_id.required' => 'Selecciona un color.',
            'color_id.exists' => 'El color seleccionado no es válido.',
            'name.required' => 'El nombre es obligatorio.',
            'plate.required' => 'La placa es obligatoria.',
            'plate.regex' => 'Formato de placa inválido. Usa XXXXXX, XX-XXXX o XXX-XXX.',
            'plate.unique' => 'Ya existe un vehículo activo con esa placa.',
            'year.required' => 'El año es obligatorio.',
            'year.min' => 'El año no puede ser anterior a 1990.',
            'year.max' => "El año no puede ser mayor a {$maxYear}.",
            'load_capacity.required' => 'La capacidad de carga es obligatoria.',
            'fuel_capacity_l.required' => 'La capacidad de combustible es obligatoria.',
            'compaction_capacity_tn.required' => 'La capacidad de compactación es obligatoria.',
            'occupant_capacity.required' => 'La capacidad de personas es obligatoria.',
            'occupant_capacity.min' => 'Debe permitir al menos 1 persona.',
            'description.max' => 'La descripción no puede superar los :max caracteres.',
            'status.required' => 'Selecciona el estado del registro.',
            'status.in' => 'El estado seleccionado no es válido.',
        ];
    }
}
