<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContractType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContractTypeController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $contractTypes = ContractType::orderByDesc('created_at')->orderByDesc('id')->get()
                ->map(fn (ContractType $type) => [
                    'id' => $type->id,
                    'name' => $type->name,
                    'description' => $type->description,
                    'has_end_date' => $type->has_end_date,
                    'status' => $type->status,
                    'created_at' => $type->created_at?->format('d/m/Y'),
                    'created_at_sort' => $type->created_at?->format('Y-m-d H:i:s'),
                    'updated_at' => $type->updated_at?->format('d/m/Y'),
                    'updated_at_sort' => $type->updated_at?->format('Y-m-d H:i:s'),
                    'created_at_full' => $type->created_at?->format('d/m/Y H:i'),
                    'updated_at_full' => $type->updated_at?->format('d/m/Y H:i'),
                ]);

            return response()->json(['data' => $contractTypes]);
        }

        return view('admin.contract-types.index');
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:50|unique:contract_types,name',
            'description' => 'nullable|string|max:255',
            'has_end_date' => 'sometimes|boolean',
        ]);

        // Asegurar que has_end_date sea booleano si viene del form
        $data['has_end_date'] = $request->boolean('has_end_date');

        $contractType = ContractType::create($data);

        return $this->respond($request, 'Tipo de contrato registrado correctamente.', $contractType);
    }

    public function update(Request $request, ContractType $contractType): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:50|unique:contract_types,name,'.$contractType->id,
            'description' => 'nullable|string|max:255',
            'has_end_date' => 'sometimes|boolean',
            'status' => 'required|in:'.ContractType::STATUS_ACTIVE.','.ContractType::STATUS_INACTIVE,
        ]);

        $data['has_end_date'] = $request->boolean('has_end_date');

        $contractType->update($data);

        return $this->respond($request, 'Tipo de contrato actualizado correctamente.', $contractType->fresh());
    }

    public function toggleStatus(Request $request, ContractType $contractType): JsonResponse|RedirectResponse
    {
        if ($contractType->isActive()) {
            // TODO: validación de contratos cuando existan
            /*
            if ($contractType->contracts()->where('status', 1)->exists()) {
                return $this->respond(
                    $request,
                    'No se puede desactivar: hay contratos activos asociados a este tipo.',
                    null,
                    success: false,
                    status: 422,
                );
            }
            */

            $contractType->update(['status' => ContractType::STATUS_INACTIVE]);
            $message = 'Tipo de contrato desactivado.';
        } else {
            $duplicated = ContractType::active()
                ->where('name', $contractType->name)
                ->whereKeyNot($contractType->getKey())
                ->exists();

            if ($duplicated) {
                return $this->respond(
                    $request,
                    'No se puede activar: ya existe un tipo de contrato activo con el mismo nombre.',
                    null,
                    success: false,
                    status: 422,
                );
            }

            $contractType->update(['status' => ContractType::STATUS_ACTIVE]);
            $message = 'Tipo de contrato activado.';
        }

        return $this->respond($request, $message, $contractType->fresh());
    }

    public function destroy(Request $request, ContractType $contractType): JsonResponse|RedirectResponse
    {
        // TODO: Validación de contratos cuando existan
        /*
        if ($contractType->contracts()->exists()) {
            return $this->respond(
                $request,
                'No se puede eliminar: existen contratos asociados a este tipo. Desactívalo en su lugar.',
                null,
                success: false,
                status: 422,
            );
        }
        */

        $contractType->delete();

        return $this->respond($request, 'Tipo de contrato eliminado correctamente.', null);
    }

    private function respond(
        Request $request,
        string $message,
        ?ContractType $contractType,
        bool $success = true,
        int $status = 200,
    ): JsonResponse|RedirectResponse {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
                'data' => $contractType,
            ], $status);
        }

        return redirect()->route('admin.contract-types.index')
            ->with($success ? 'success' : 'error', $message);
    }
}