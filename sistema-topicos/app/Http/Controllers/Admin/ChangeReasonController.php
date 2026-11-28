<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChangeReason;
use App\Models\OperationSubstitution;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ChangeReasonController extends Controller
{
    /**
     * Lista de motivos de cambios en las programaciones (Avance 06 - 2.a.1).
     * La vista carga la tabla por AJAX; las peticiones AJAX reciben los datos en JSON.
     */
    public function index(Request $request): View|JsonResponse
    {
        if (! $request->ajax() && ! $request->wantsJson()) {
            return view('admin.change_reasons.index');
        }

        $reasons = ChangeReason::orderBy('name')->get()->map(fn (ChangeReason $reason) => [
            'id' => $reason->id,
            'name' => $reason->name,
            'description' => $reason->description,
            'created_at_sort' => $reason->created_at?->format('Y-m-d H:i:s'),
            'created_at_full' => $reason->created_at?->format('d/m/Y H:i'),
            'updated_at_sort' => $reason->updated_at?->format('Y-m-d H:i:s'),
            'updated_at_full' => $reason->updated_at?->format('d/m/Y H:i'),
        ]);

        return response()->json(['data' => $reasons]);
    }

    /**
     * Registra un nuevo motivo de cambio (Avance 06 - 2.a.2).
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $this->validateData($request);

        $reason = ChangeReason::create($data + ['status' => 'active']);

        return $this->respond($request, 'Motivo de cambio registrado correctamente.', $reason);
    }

    public function update(Request $request, ChangeReason $changeReason): JsonResponse|RedirectResponse
    {
        $data = $this->validateData($request, $changeReason);

        $changeReason->update($data);

        return $this->respond($request, 'Motivo de cambio actualizado correctamente.', $changeReason);
    }

    /**
     * Elimina un motivo solo si no ha sido usado en algún cambio registrado (Fila 42).
     */
    public function destroy(Request $request, ChangeReason $changeReason): JsonResponse|RedirectResponse
    {
        $isUsed = $changeReason->substitutions()->exists()
            || OperationSubstitution::where('reason', $changeReason->name)->exists();

        if ($isUsed) {
            return $this->respond(
                $request,
                'No se puede eliminar este motivo porque ya está asociado a cambios registrados en las programaciones.',
                success: false,
                status: 422,
            );
        }

        $changeReason->delete();

        return $this->respond($request, 'Motivo de cambio eliminado correctamente.');
    }

    /**
     * El nombre se guarda en mayúsculas; por eso se compara en mayúsculas para evitar duplicados.
     *
     * @return array{name: string, description: string}
     */
    private function validateData(Request $request, ?ChangeReason $changeReason = null): array
    {
        $request->merge([
            'name' => mb_strtoupper(trim((string) $request->input('name'))),
            'description' => trim((string) $request->input('description')),
        ]);

        return $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('change_reasons', 'name')->ignore($changeReason?->id)],
            'description' => ['required', 'string', 'max:500'],
        ], [
            'name.required' => 'El nombre del motivo es obligatorio.',
            'name.max' => 'El nombre no puede superar los 120 caracteres.',
            'name.unique' => 'Ya existe un motivo registrado con este nombre.',
            'description.required' => 'La descripción del motivo es obligatoria.',
            'description.max' => 'La descripción no puede superar los 500 caracteres.',
        ]);
    }

    private function respond(
        Request $request,
        string $message,
        mixed $data = null,
        bool $success = true,
        int $status = 200,
    ): JsonResponse|RedirectResponse {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => $success, 'message' => $message, 'data' => $data], $status);
        }

        return redirect()->route('admin.change-reasons.index')->with($success ? 'success' : 'error', $message);
    }
}
