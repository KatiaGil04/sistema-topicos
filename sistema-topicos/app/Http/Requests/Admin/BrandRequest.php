<?php

namespace App\Http\Requests\Admin;

use App\Models\Brand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BrandRequest extends FormRequest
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

        if ((int) $this->input('status') === Brand::STATUS_ACTIVE) {
            $nameRules[] = Rule::unique('brands', 'name')
                ->where('status', Brand::STATUS_ACTIVE)
                ->ignore($this->route('brand')?->id);
        }

        return [
            'name' => $nameRules,
            'description' => ['nullable', 'string', 'max:500'],
            // La imagen es opcional, como pide la guía: una marca puede registrarse sin logo.
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status' => ['required', Rule::in([Brand::STATUS_ACTIVE, Brand::STATUS_INACTIVE])],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'El nombre es obligatorio.',
            'name.max' => 'El nombre no puede superar los :max caracteres.',
            'name.unique' => 'Ya existe una marca activa con ese nombre.',
            'description.max' => 'La descripción no puede superar los :max caracteres.',
            'logo.image' => 'El logo debe ser una imagen.',
            'logo.mimes' => 'El logo debe ser JPG, PNG o WEBP.',
            'logo.max' => 'El logo no puede superar los 2 MB.',
            'status.required' => 'Selecciona el estado del registro.',
            'status.in' => 'El estado seleccionado no es válido.',
        ];
    }
}
