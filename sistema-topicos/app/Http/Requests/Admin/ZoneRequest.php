<?php

namespace App\Http\Requests\Admin;

use App\Models\Sector;
use App\Models\Zone;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ZoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * El polígono llega del editor como texto JSON ([[lat, lng], ...]) en un input oculto.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->name)) {
            $this->merge(['name' => trim($this->name)]);
        }

        if (is_string($this->coordinates)) {
            $decoded = json_decode($this->coordinates, true);
            $this->merge(['coordinates' => is_array($decoded) ? $decoded : null]);
        }
    }

    public function rules(): array
    {
        $zone = $this->route('zone');

        // El sector debe estar activo, salvo que sea el que la zona ya tenía (para no perder el valor guardado).
        $sectorRules = ['required', 'integer'];
        $sectorRules[] = (int) $this->input('sector_id') === (int) $zone?->sector_id
            ? Rule::exists('sectors', 'id')
            : Rule::exists('sectors', 'id')->where('status', Sector::STATUS_ACTIVE);

        $nameRules = ['required', 'string', 'max:100'];
        // bail: si el polígono no es válido no tiene sentido compararlo con las demás zonas.
        $coordinatesRules = ['bail', 'required', 'array', 'min:3', 'max:500', $this->validPoints(...)];

        // Nombre único y perímetro sin superponerse solo entre las zonas activas: una inactiva no bloquea.
        if ((int) $this->input('status', Zone::STATUS_ACTIVE) === Zone::STATUS_ACTIVE) {
            $nameRules[] = Rule::unique('zones', 'name')
                ->where('status', Zone::STATUS_ACTIVE)
                ->ignore($zone?->id);
            $coordinatesRules[] = $this->doesNotOverlap(...);
        }

        return [
            'sector_id' => $sectorRules,
            'name' => $nameRules,
            'coordinates' => $coordinatesRules,
            'description' => ['nullable', 'string', 'max:500'],
            // Al registrar no se muestra el estado: la zona nace activa.
            'status' => [$zone ? 'required' : 'sometimes', Rule::in([Zone::STATUS_ACTIVE, Zone::STATUS_INACTIVE])],
        ];
    }

    public function messages(): array
    {
        return [
            'sector_id.required' => 'Selecciona el sector de la zona.',
            'sector_id.exists' => 'El sector seleccionado no existe o está inactivo.',
            'name.required' => 'El nombre es obligatorio.',
            'name.max' => 'El nombre no puede superar los :max caracteres.',
            'name.unique' => 'Ya existe una zona activa con ese nombre.',
            'coordinates.required' => 'Dibuja el límite de la zona en el mapa.',
            'coordinates.array' => 'Dibuja el límite de la zona en el mapa.',
            'coordinates.min' => 'El límite de la zona necesita al menos :min vértices.',
            'coordinates.max' => 'El límite de la zona no puede tener más de :max vértices.',
            'description.max' => 'La descripción no puede superar los :max caracteres.',
            'status.required' => 'Selecciona el estado del registro.',
            'status.in' => 'El estado seleccionado no es válido.',
        ];
    }

    /**
     * Cada vértice debe ser [lat, lng] con valores geográficos válidos.
     * Se valida en una sola regla para que el error se pinte bajo el campo "coordinates" del formulario.
     */
    private function validPoints(string $attribute, mixed $points, Closure $fail): void
    {
        foreach ($points as $point) {
            $point = is_array($point) ? array_values($point) : [];

            $isValid = count($point) === 2
                && is_numeric($point[0]) && abs((float) $point[0]) <= 90
                && is_numeric($point[1]) && abs((float) $point[1]) <= 180;

            if (! $isValid) {
                $fail('El límite de la zona tiene coordenadas no válidas. Vuelve a dibujarlo.');

                return;
            }
        }
    }

    /**
     * Dos zonas activas no pueden compartir superficie (sí pueden compartir un borde).
     */
    private function doesNotOverlap(string $attribute, mixed $points, Closure $fail): void
    {
        $overlapping = Zone::firstOverlapping($points, $this->route('zone')?->id);

        if ($overlapping) {
            $fail("El límite se superpone con la zona «{$overlapping->name}». Ajústalo para que solo compartan el borde.");
        }
    }
}
