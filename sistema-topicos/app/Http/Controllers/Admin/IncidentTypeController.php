<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IncidentType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IncidentTypeController extends Controller
{
    /**
     * Muestra la lista de tipos de incidencia.
     */
    public function index(): View
    {
        $incidentTypes = IncidentType::all();

        return view('admin.incident_types.index', compact('incidentTypes'));
    }

    /**
     * Registra un nuevo tipo de incidencia.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:incident_types,name'],
            'description' => ['nullable', 'string', 'max:500'],
            'suggested_urgency' => ['nullable', 'string', 'in:baja,media,alta,critica'],
            'status' => ['required', 'in:active,inactive'],
        ], [
            'name.required' => 'El nombre del tipo de incidencia es obligatorio.',
            'name.unique' => 'Ya existe un tipo de incidencia con este nombre.',
            'suggested_urgency.in' => 'La urgencia sugerida debe ser baja, media, alta o crítica.',
            'status.in' => 'El estado seleccionado no es válido.',
        ]);

        IncidentType::create($validated);

        return redirect()->route('admin.incident-types.index')->with('success', 'Tipo de incidencia registrado correctamente');
    }

    /**
     * Actualiza un tipo de incidencia existente.
     */
    public function update(Request $request, IncidentType $incidentType): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:incident_types,name,'.$incidentType->id],
            'description' => ['nullable', 'string', 'max:500'],
            'suggested_urgency' => ['nullable', 'string', 'in:baja,media,alta,critica'],
            'status' => ['required', 'in:active,inactive'],
        ], [
            'name.required' => 'El nombre del tipo de incidencia es obligatorio.',
            'name.unique' => 'Ya existe un tipo de incidencia con este nombre.',
            'suggested_urgency.in' => 'La urgencia sugerida debe ser baja, media, alta o crítica.',
            'status.in' => 'El estado seleccionado no es válido.',
        ]);

        $incidentType->update($validated);

        return redirect()->route('admin.incident-types.index')->with('success', 'Tipo de incidencia actualizado correctamente');
    }

    /**
     * Desactiva o activa el tipo de incidencia (interruptor con confirmación).
     */
    public function toggleStatus(IncidentType $incidentType): RedirectResponse
    {
        $newStatus = $incidentType->status === 'active' ? 'inactive' : 'active';
        $incidentType->update(['status' => $newStatus]);

        $mensaje = $newStatus === 'active'
            ? 'Tipo de incidencia activado'
            : 'Tipo de incidencia desactivado';

        return redirect()->route('admin.incident-types.index')->with('success', $mensaje);
    }

    /**
     * Elimina el recurso de la base de datos o lo desactiva si tiene incidencias vinculadas.
     */
    public function destroy(IncidentType $incidentType): RedirectResponse
    {
        // Regla: No eliminar un tipo con incidencias registradas, solo desactivarlo.
        if ($incidentType->hasIncidents()) {
            $incidentType->update(['status' => 'inactive']);

            return redirect()->route('admin.incident-types.index')->with(
                'error',
                'No se puede eliminar porque tiene incidencias registradas asociadas. Ha sido desactivado automáticamente.'
            );
        }

        $incidentType->delete();

        return redirect()->route('admin.incident-types.index')->with('success', 'Tipo de incidencia eliminado correctamente');
    }
}
