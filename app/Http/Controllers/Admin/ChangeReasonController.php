<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChangeReason;
use App\Models\OperationSubstitution;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChangeReasonController extends Controller
{
    /**
     * Muestra la lista de motivos de cambios en las programaciones (Avance 06 - 2.a.1).
     */
    public function index(): View
    {
        $changeReasons = ChangeReason::orderBy('name')->get();

        return view('admin.change_reasons.index', compact('changeReasons'));
    }

    /**
     * Registra un nuevo motivo de cambio (Avance 06 - 2.a.2).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:change_reasons,name'],
            'description' => ['required', 'string', 'max:500'],
        ], [
            'name.required' => 'El nombre del motivo es obligatorio.',
            'name.unique' => 'Ya existe un motivo registrado con este nombre.',
            'description.required' => 'La descripción del motivo es obligatoria.',
        ]);

        ChangeReason::create([
            'name' => mb_strtoupper(trim($validated['name'])),
            'description' => trim($validated['description']),
            'status' => 'active',
        ]);

        return redirect()->route('admin.change-reasons.index')->with('success', 'Motivo de cambio registrado correctamente.');
    }

    /**
     * Actualiza un motivo de cambio existente.
     */
    public function update(Request $request, ChangeReason $changeReason): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:change_reasons,name,'.$changeReason->id],
            'description' => ['required', 'string', 'max:500'],
        ], [
            'name.required' => 'El nombre del motivo es obligatorio.',
            'name.unique' => 'Ya existe un motivo registrado con este nombre.',
            'description.required' => 'La descripción del motivo es obligatoria.',
        ]);

        $changeReason->update([
            'name' => mb_strtoupper(trim($validated['name'])),
            'description' => trim($validated['description']),
        ]);

        return redirect()->route('admin.change-reasons.index')->with('success', 'Motivo de cambio actualizado correctamente.');
    }

    /**
     * Elimina un motivo de cambio si no ha sido utilizado en algún cambio registrado (Fila 42).
     */
    public function destroy(ChangeReason $changeReason): RedirectResponse
    {
        $isUsed = $changeReason->substitutions()->exists()
            || OperationSubstitution::where('reason', $changeReason->name)->exists();

        if ($isUsed) {
            return redirect()->route('admin.change-reasons.index')->with(
                'error',
                'No se puede eliminar este motivo porque ya está asociado a cambios registrados en las programaciones.'
            );
        }

        $changeReason->delete();

        return redirect()->route('admin.change-reasons.index')->with('success', 'Motivo de cambio eliminado correctamente.');
    }
}
