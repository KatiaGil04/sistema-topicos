<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VehicleTypeRequest;
use App\Models\VehicleType;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class VehicleTypeController extends Controller
{
    public function index(): View
    {
        $vehicleTypes = VehicleType::orderByDesc('created_at')->orderByDesc('id')->get();

        return view('admin.vehicle-types.index', compact('vehicleTypes'));
    }

    public function store(VehicleTypeRequest $request): RedirectResponse
    {
        VehicleType::create($request->validated());

        return redirect()->route('admin.vehicle-types.index')
            ->with('success', 'Tipo de vehículo registrado correctamente.');
    }

    public function update(VehicleTypeRequest $request, VehicleType $vehicleType): RedirectResponse
    {
        $vehicleType->update($request->validated());

        return redirect()->route('admin.vehicle-types.index')
            ->with('success', 'Tipo de vehículo actualizado correctamente.');
    }

    /**
     * Baja lógica: activa o desactiva el tipo sin borrar el registro,
     * para conservar los vehículos históricos que lo usan.
     */
    public function toggleStatus(VehicleType $vehicleType): RedirectResponse
    {
        if ($vehicleType->isActive()) {
            // TODO (módulo Vehículos): bloquear si tiene vehículos activos asociados.
            $vehicleType->update(['status' => VehicleType::STATUS_INACTIVE]);
            $message = 'Tipo de vehículo desactivado.';
        } else {
            $duplicated = VehicleType::active()
                ->where('name', $vehicleType->name)
                ->whereKeyNot($vehicleType->getKey())
                ->exists();

            if ($duplicated) {
                return redirect()->route('admin.vehicle-types.index')
                    ->with('error', 'No se puede activar: ya existe un tipo activo con el mismo nombre.');
            }

            $vehicleType->update(['status' => VehicleType::STATUS_ACTIVE]);
            $message = 'Tipo de vehículo activado.';
        }

        return redirect()->route('admin.vehicle-types.index')->with('success', $message);
    }
}
