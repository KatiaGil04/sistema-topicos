<?php

namespace App\Http\Requests\Admin;

use App\Models\BrandModel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BrandModelRequest extends FormRequest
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
        if (is_string($this->code)) {
            $merge['code'] = strtoupper(trim($this->code));
        }
        if ($merge) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        $codeRules = ['required', 'string', 'max:50'];
        $nameRules = ['required', 'string', 'max:100'];

        if ((int) $this->input('status') === BrandModel::STATUS_ACTIVE) {
            // Código único a nivel global (es el identificador), nombre único solo dentro de la misma marca.
            $codeRules[] = Rule::unique('brandmodels', 'code')
                ->where('status', BrandModel::STATUS_ACTIVE)
                ->ignore($this->route('brand_model')?->id);

            $nameRules[] = Rule::unique('brandmodels', 'name')
                ->where(fn ($q) => $q->where('status', BrandModel::STATUS_ACTIVE)
                    ->where('brand_id', $this->input('brand_id')))
                ->ignore($this->route('brand_model')?->id);
        }

        return [
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
            'name' => $nameRules,
            'code' => $codeRules,
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in([BrandModel::STATUS_ACTIVE, BrandModel::STATUS_INACTIVE])],
        ];
    }

    public function messages(): array
    {
        return [
            'brand_id.required' => 'Selecciona una marca.',
            'brand_id.exists' => 'La marca seleccionada no es válida.',
            'name.required' => 'El nombre es obligatorio.',
            'name.unique' => 'Ya existe un modelo activo con ese nombre para esta marca.',
            'code.required' => 'El código es obligatorio.',
            'code.unique' => 'Ya existe un modelo activo con ese código.',
            'description.max' => 'La descripción no puede superar los :max caracteres.',
            'status.required' => 'Selecciona el estado del registro.',
            'status.in' => 'El estado seleccionado no es válido.',
        ];
    }
}
