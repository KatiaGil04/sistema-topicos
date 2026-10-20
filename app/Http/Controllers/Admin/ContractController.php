<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\ContractType;
use App\Models\Personnel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ContractController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $contracts = Contract::with(['personnel', 'contractType'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get()
                ->map(fn (Contract $item) => [
                    'id' => $item->id,
                    'personnel_id' => $item->personnel_id,
                    'personnel' => $item->personnel ? [
                        'full_name' => $item->personnel->first_name.' '.$item->personnel->last_name,
                        'dni' => $item->personnel->dni,
                    ] : null,
                    'contract_type_id' => $item->contract_type_id,
                    'contract_type' => $item->contractType ? [
                        'name' => $item->contractType->name,
                        'has_end_date' => $item->contractType->has_end_date,
                    ] : null,
                    'start_date' => $item->start_date?->format('Y-m-d'),
                    'end_date' => $item->end_date?->format('Y-m-d'),
                    'salary' => $item->salary,
                    'trial_period' => $item->trial_period,
                    'status' => $item->status,
                    'created_at' => $item->created_at?->format('d/m/Y'),
                    'created_at_sort' => $item->created_at?->format('Y-m-d H:i:s'),
                    'updated_at' => $item->updated_at?->format('d/m/Y'),
                    'updated_at_sort' => $item->updated_at?->format('Y-m-d H:i:s'),
                    'created_at_full' => $item->created_at?->format('d/m/Y H:i'),
                    'updated_at_full' => $item->updated_at?->format('d/m/Y H:i'),
                ]);

            return response()->json(['data' => $contracts]);
        }

        $personnelList = Personnel::active()->orderBy('first_name')->get();
        $contractTypes = ContractType::active()->orderBy('name')->get();

        return view('admin.contracts.index', compact('personnelList', 'contractTypes'));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $this->validateContract($request);

        $contract = Contract::create($validated);
        $contract->load(['personnel', 'contractType']);

        return $this->respond($request, 'Contrato registrado correctamente.', $contract);
    }

    public function update(Request $request, Contract $contract): JsonResponse|RedirectResponse
    {
        $validated = $this->validateContract($request, $contract);

        $contract->update($validated);
        $contract->load(['personnel', 'contractType']);

        return $this->respond($request, 'Contrato actualizado correctamente.', $contract->fresh());
    }

    public function toggleStatus(Request $request, Contract $contract): JsonResponse|RedirectResponse
    {
        if ($contract->isActive()) {
            $contract->update(['status' => Contract::STATUS_INACTIVE]);
            $message = 'Contrato finalizado/desactivado.';
        } else {
            $this->ensureCanBeActive(
                $contract->personnel_id,
                $contract->end_date?->format('Y-m-d'),
                $contract,
            );

            $contract->update(['status' => Contract::STATUS_ACTIVE]);
            $message = 'Contrato activado.';
        }

        $contract->load(['personnel', 'contractType']);

        return $this->respond($request, $message, $contract->fresh());
    }

    public function destroy(Request $request, Contract $contract): JsonResponse|RedirectResponse
    {
        $contract->delete();

        return $this->respond($request, 'Contrato eliminado correctamente.', null);
    }

    private function validateContract(Request $request, ?Contract $contract = null): array
    {
        $validated = $request->validate([
            'personnel_id' => 'required|exists:personnels,id',
            'contract_type_id' => 'required|exists:contract_types,id',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'salary' => 'required|numeric|min:0',
            'trial_period' => 'nullable|string|max:50',
            'status' => 'required|in:0,1',
        ]);

        // Regla de negocio: Validar si el tipo de contrato exige fecha final
        $contractType = ContractType::find($validated['contract_type_id']);
        if ($contractType && $contractType->has_end_date) {
            if (empty($validated['end_date'])) {
                abort(response()->json([
                    'message' => 'El campo de fecha de finalización es obligatorio para este tipo de contrato.',
                    'errors' => ['end_date' => ['La fecha de finalización es requerida para contratos temporales.']],
                ], 422));
            }
        } else {
            // Si no exige fecha fin (Permanente/Nombrado), la limpiamos
            $validated['end_date'] = null;
        }

        $this->ensureRehireWaitingPeriodIsRespected(
            (int) $validated['personnel_id'],
            $validated['start_date'],
            $contract,
        );

        if ((int) $validated['status'] === Contract::STATUS_ACTIVE) {
            $this->ensureCanBeActive(
                (int) $validated['personnel_id'],
                $validated['end_date'] ?? null,
                $contract,
            );
        }

        return $validated;
    }

    /**
     * Regla de negocio: un contrato vencido no puede estar activo y el personal
     * solo puede tener un contrato activo a la vez.
     *
     * @throws ValidationException
     */
    private function ensureCanBeActive(int $personnelId, ?string $endDate, ?Contract $contract = null): void
    {
        if ($endDate !== null && Carbon::parse($endDate)->lt(today())) {
            throw ValidationException::withMessages([
                'end_date' => 'No se puede activar un contrato cuya fecha de finalización ya pasó.',
            ]);
        }

        $hasAnotherActiveContract = Contract::active()
            ->where('personnel_id', $personnelId)
            ->when($contract, fn ($query) => $query->whereKeyNot($contract->getKey()))
            ->exists();

        if ($hasAnotherActiveContract) {
            throw ValidationException::withMessages([
                'personnel_id' => 'El personal ya tiene un contrato activo. Finalícelo antes de registrar o activar otro.',
            ]);
        }
    }

    /**
     * REGLA DE NEGOCIO: tras finalizar un contrato temporal (tipo de contrato con
     * fecha fin), la persona no puede ser contratada de nuevo hasta que pasen
     * Contract::REHIRE_WAITING_MONTHS meses (ver constante en el modelo Contract).
     *
     * @throws ValidationException
     */
    private function ensureRehireWaitingPeriodIsRespected(int $personnelId, string $startDate, ?Contract $contract = null): void
    {
        $newStartDate = Carbon::parse($startDate)->startOfDay();

        $lastTemporaryContract = Contract::where('personnel_id', $personnelId)
            ->whereNotNull('end_date')
            ->whereHas('contractType', fn ($query) => $query->where('has_end_date', true))
            ->when($contract, fn ($query) => $query->whereKeyNot($contract->getKey()))
            ->whereDate('end_date', '<=', $newStartDate)
            ->orderByDesc('end_date')
            ->first();

        if ($lastTemporaryContract === null) {
            return;
        }

        $canBeHiredFrom = $lastTemporaryContract->end_date
            ->copy()
            ->addMonthsNoOverflow(Contract::REHIRE_WAITING_MONTHS);

        if ($newStartDate->lt($canBeHiredFrom)) {
            throw ValidationException::withMessages([
                'start_date' => 'El personal terminó un contrato temporal el '
                    .$lastTemporaryContract->end_date->format('d/m/Y')
                    .' y no puede ser contratado nuevamente hasta el '
                    .$canBeHiredFrom->format('d/m/Y').'.',
            ]);
        }
    }

    private function respond(
        Request $request,
        string $message,
        mixed $data = null,
        bool $success = true,
        int $status = 200,
    ): JsonResponse|RedirectResponse {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
                'data' => $data,
            ], $status);
        }

        return redirect()->route('admin.contracts.index')
            ->with($success ? 'success' : 'error', $message);
    }
}
