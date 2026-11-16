<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChangeReason;
use App\Models\Operation;
use App\Models\OperationCrew;
use App\Models\OperationSubstitution;
use App\Models\Personnel;
use App\Models\Shift;
use App\Models\Vehicle;
use App\Models\Zone;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ScheduleChangeController extends Controller
{
    /**
     * Listado de cambios realizados a las programaciones (Avance 06 - Fila 43).
     */
    public function index(Request $request): View
    {
        $query = OperationSubstitution::with(['operation.shiftModel', 'operation.zoneModel', 'changeReason'])
            ->orderByDesc('substituted_at')
            ->orderByDesc('id');

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('substituted_at', [
                $request->start_date.' 00:00:00',
                $request->end_date.' 23:59:59',
            ]);
        } elseif ($request->filled('start_date')) {
            $query->whereDate('substituted_at', '>=', $request->start_date);
        } elseif ($request->filled('end_date')) {
            $query->whereDate('substituted_at', '<=', $request->end_date);
        }

        if ($request->filled('type')) {
            $typeFilter = mb_strtolower($request->input('type'));
            if ($typeFilter === 'ocupante') {
                $query->whereIn('type', ['ocupante', 'ayudante', 'personal', 'Personal']);
            } elseif ($typeFilter === 'fecha') {
                $query->whereIn('type', ['fecha', 'Fecha']);
            } elseif ($typeFilter === 'turno') {
                $query->whereIn('type', ['turno', 'Turno']);
            } elseif ($typeFilter === 'vehiculo') {
                $query->whereIn('type', ['vehiculo', 'Vehículo']);
            } else {
                $query->where('type', $typeFilter);
            }
        }

        $changes = $query->get();

        $changeReasons = ChangeReason::active()->orderBy('name')->get();
        $zones = Zone::active()->orderBy('name')->get();
        $shifts = Shift::where('status', 1)->orderBy('name')->get();
        $vehicles = Vehicle::with('model')->where('status', 1)->orderBy('code')->get();
        $drivers = Personnel::with('personnelType')
            ->where('status', Personnel::STATUS_ACTIVE)
            ->whereHas('personnelType', fn ($q) => $q->where('name', 'like', '%Conductor%')->orWhere('name', 'like', '%Chofer%'))
            ->orderBy('first_name')
            ->get();
        $assistants = Personnel::with('personnelType')
            ->where('status', Personnel::STATUS_ACTIVE)
            ->whereHas('personnelType', fn ($q) => $q->where('name', 'like', '%Ayudante%')->orWhere('name', 'like', '%Operario%'))
            ->orderBy('first_name')
            ->get();

        return view('admin.schedule_changes.index', compact(
            'changes',
            'changeReasons',
            'zones',
            'shifts',
            'vehicles',
            'drivers',
            'assistants'
        ));
    }

    /**
     * Aplica un nuevo cambio masivo en las programaciones revalidando disponibilidad (Avance 06 - Fila 44).
     */
    public function storeMassive(Request $request): RedirectResponse
    {
        $type = $request->input('type');

        $rules = [
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'new_target_date' => $type === 'fecha' ? ['required', 'date'] : ['nullable', 'date'],
            'zone_ids' => ['nullable', 'array'],
            'zone_ids.*' => ['integer', 'exists:zones,id'],
            'type' => ['required', 'in:turno,vehiculo,conductor,ocupante,fecha'],
            'change_reason_id' => ['required', 'exists:change_reasons,id'],
            'additional_description' => ['nullable', 'string', 'max:500'],
            'full_description' => ['required', 'string', 'max:1000'],
        ];

        if ($type !== 'fecha') {
            $rules['old_resource_id'] = ['required', 'integer'];
            $rules['new_resource_id'] = ['required', 'integer', 'different:old_resource_id'];
        }

        $validated = $request->validate($rules, [
            'new_resource_id.different' => 'El nuevo recurso debe ser diferente al recurso a reemplazar.',
            'new_target_date.required' => 'Debe seleccionar la nueva fecha a la que se reprogramarán las operaciones.',
            'change_reason_id.required' => 'Debe seleccionar un motivo predefinido.',
        ]);

        $reasonModel = ChangeReason::findOrFail($validated['change_reason_id']);
        $authorName = auth()->user()?->name ?? 'Supervisor de Operaciones';

        $operationsQuery = Operation::with(['activeCrews', 'shiftModel', 'vehicleModel'])
            ->whereBetween('date', [$validated['start_date'], $validated['end_date']])
            ->whereIn('status', [Operation::STATUS_SCHEDULED, Operation::STATUS_RESCHEDULED]);

        if (! empty($validated['zone_ids'])) {
            $zoneNames = Zone::whereIn('id', $validated['zone_ids'])->pluck('name')->all();
            $operationsQuery->where(function ($q) use ($validated, $zoneNames) {
                $q->whereIn('zone_id', $validated['zone_ids'])
                    ->orWhereIn('zone', $zoneNames);
            });
        }

        $operations = $operationsQuery->get();
        $affectedCount = 0;
        $skippedErrors = [];

        DB::transaction(function () use ($operations, $validated, $reasonModel, $authorName, &$affectedCount, &$skippedErrors) {
            $optionalNewDate = ! empty($validated['new_target_date'])
                ? Carbon::parse($validated['new_target_date'])->format('Y-m-d')
                : null;

            if ($validated['type'] === 'fecha') {
                $targetDateStr = $optionalNewDate ?? Carbon::parse($validated['start_date'])->format('Y-m-d');

                foreach ($operations as $op) {
                    $oldDateStr = $op->date?->format('Y-m-d') ?? today()->format('Y-m-d');
                    if ($oldDateStr === $targetDateStr) {
                        continue;
                    }

                    $outgoingText = Carbon::parse($oldDateStr)->format('d/m/Y');
                    $incomingText = Carbon::parse($targetDateStr)->format('d/m/Y');

                    $op->update([
                        'date' => $targetDateStr,
                        'status' => Operation::STATUS_RESCHEDULED,
                    ]);

                    OperationSubstitution::create([
                        'operation_id' => $op->id,
                        'change_reason_id' => $reasonModel->id,
                        'type' => 'fecha',
                        'previous_date' => $oldDateStr,
                        'new_date' => $targetDateStr,
                        'outgoing_resource' => "Fecha: {$outgoingText}",
                        'incoming_resource' => "Fecha: {$incomingText}",
                        'reason' => $reasonModel->name,
                        'description' => $validated['full_description'],
                        'authorized_by' => $authorName,
                        'substituted_at' => now(),
                    ]);

                    $op->syncCrewAttendances();
                    $affectedCount++;
                }
            } elseif ($validated['type'] === 'turno') {
                $oldShift = Shift::findOrFail($validated['old_resource_id']);
                $newShift = Shift::findOrFail($validated['new_resource_id']);

                foreach ($operations as $op) {
                    $matchesShift = $op->shift_id === $oldShift->id
                        || str_contains(mb_strtolower((string) $op->shift), mb_strtolower($oldShift->name));

                    if (! $matchesShift) {
                        continue;
                    }

                    $oldDateStr = $op->date?->format('Y-m-d') ?? today()->format('Y-m-d');
                    $newDateStr = $optionalNewDate ?? $oldDateStr;

                    $outgoingText = "{$oldShift->name} ({$oldShift->start_time} - {$oldShift->end_time})";
                    $incomingText = "{$newShift->name} ({$newShift->start_time} - {$newShift->end_time})";

                    $op->update([
                        'date' => $newDateStr,
                        'shift_id' => $newShift->id,
                        'shift' => $incomingText,
                        'scheduled_start_time' => substr($newShift->start_time, 0, 5),
                        'scheduled_end_time' => substr($newShift->end_time, 0, 5),
                        'status' => Operation::STATUS_RESCHEDULED,
                    ]);

                    OperationSubstitution::create([
                        'operation_id' => $op->id,
                        'change_reason_id' => $reasonModel->id,
                        'type' => 'turno',
                        'previous_date' => $oldDateStr,
                        'new_date' => $newDateStr,
                        'outgoing_resource' => $outgoingText,
                        'incoming_resource' => $incomingText,
                        'reason' => $reasonModel->name,
                        'description' => $validated['full_description'],
                        'authorized_by' => $authorName,
                        'substituted_at' => now(),
                    ]);

                    $op->syncCrewAttendances();
                    $affectedCount++;
                }
            } elseif ($validated['type'] === 'vehiculo') {
                $oldVeh = Vehicle::findOrFail($validated['old_resource_id']);
                $newVeh = Vehicle::findOrFail($validated['new_resource_id']);

                if (! $newVeh->isActive()) {
                    $skippedErrors[] = "El vehículo {$newVeh->code} se encuentra inactivo.";

                    return;
                }

                foreach ($operations as $op) {
                    $matchesVeh = $op->vehicle_id === $oldVeh->id
                        || str_contains((string) $op->vehicle, $oldVeh->code)
                        || str_contains((string) $op->vehicle, $oldVeh->plate);

                    if (! $matchesVeh) {
                        continue;
                    }

                    $oldDateStr = $op->date?->format('Y-m-d') ?? today()->format('Y-m-d');
                    $newDateStr = $optionalNewDate ?? $oldDateStr;

                    $conflictVeh = Operation::where('id', '!=', $op->id)
                        ->whereDate('date', $newDateStr)
                        ->where('shift', $op->shift)
                        ->whereNotIn('status', [Operation::STATUS_CANCELLED, Operation::STATUS_FINISHED])
                        ->where(function ($q) use ($newVeh) {
                            $q->where('vehicle_id', $newVeh->id)
                                ->orWhere('vehicle', 'like', "%{$newVeh->code}%");
                        })
                        ->exists();

                    if ($conflictVeh) {
                        $skippedErrors[] = "El vehículo {$newVeh->code} ya está asignado en otra programación el {$newDateStr} ({$op->shift}).";

                        continue;
                    }

                    $outgoingText = "{$oldVeh->code} - {$oldVeh->plate}";
                    $incomingText = "{$newVeh->code} - {$newVeh->plate}";

                    $op->update([
                        'date' => $newDateStr,
                        'vehicle_id' => $newVeh->id,
                        'vehicle' => $incomingText,
                        'vehicle_status' => 'disponible',
                        'status' => Operation::STATUS_RESCHEDULED,
                    ]);

                    OperationSubstitution::create([
                        'operation_id' => $op->id,
                        'change_reason_id' => $reasonModel->id,
                        'type' => 'vehiculo',
                        'previous_date' => $oldDateStr,
                        'new_date' => $newDateStr,
                        'outgoing_resource' => $outgoingText,
                        'incoming_resource' => $incomingText,
                        'reason' => $reasonModel->name,
                        'description' => $validated['full_description'],
                        'authorized_by' => $authorName,
                        'substituted_at' => now(),
                    ]);

                    $affectedCount++;
                }
            } else {
                $oldPerson = Personnel::findOrFail($validated['old_resource_id']);
                $newPerson = Personnel::findOrFail($validated['new_resource_id']);
                $oldFullName = "{$oldPerson->first_name} {$oldPerson->last_name}";
                $newFullName = "{$newPerson->first_name} {$newPerson->last_name}";
                $roleLabel = $validated['type'] === 'conductor' ? 'Conductor' : 'Ayudante';

                if (! $newPerson->isActive()) {
                    $skippedErrors[] = "El personal {$newFullName} se encuentra inactivo.";

                    return;
                }

                foreach ($operations as $op) {
                    $matchingCrew = $op->activeCrews->first(function (OperationCrew $crew) use ($oldPerson, $oldFullName) {
                        return $crew->personnel_id === $oldPerson->id
                            || $crew->dni === $oldPerson->dni
                            || str_contains(mb_strtolower($crew->person_name), mb_strtolower($oldFullName));
                    });

                    if (! $matchingCrew) {
                        continue;
                    }

                    $oldDateStr = $op->date?->format('Y-m-d') ?? today()->format('Y-m-d');
                    $newDateStr = $optionalNewDate ?? $oldDateStr;

                    if ($newPerson->isOnVacationOn($newDateStr)) {
                        $skippedErrors[] = "{$newFullName} tiene vacaciones aprobadas el {$newDateStr}.";

                        continue;
                    }

                    $conflictCrew = OperationCrew::where('is_active', true)
                        ->where('operation_id', '!=', $op->id)
                        ->where(function ($q) use ($newPerson, $newFullName) {
                            $q->where('personnel_id', $newPerson->id)
                                ->orWhere('dni', $newPerson->dni)
                                ->orWhere('person_name', $newFullName);
                        })
                        ->whereHas('operation', function ($q) use ($newDateStr, $op) {
                            $q->whereDate('date', $newDateStr)
                                ->where('shift', $op->shift)
                                ->whereNotIn('status', [Operation::STATUS_CANCELLED, Operation::STATUS_FINISHED]);
                        })
                        ->exists();

                    if ($conflictCrew) {
                        $skippedErrors[] = "{$newFullName} ya está programado en otro recorrido el {$newDateStr} ({$op->shift}).";

                        continue;
                    }

                    $matchingCrew->update(['is_active' => false]);

                    OperationCrew::create([
                        'operation_id' => $op->id,
                        'personnel_id' => $newPerson->id,
                        'person_name' => $newFullName,
                        'dni' => $newPerson->dni,
                        'role' => $matchingCrew->role ?: $roleLabel,
                        'attendance_status' => 'asistio',
                        'is_active' => true,
                        'notes' => 'Cambio masivo: '.$validated['full_description'],
                    ]);

                    $op->update([
                        'date' => $newDateStr,
                        'status' => Operation::STATUS_RESCHEDULED,
                    ]);

                    OperationSubstitution::create([
                        'operation_id' => $op->id,
                        'change_reason_id' => $reasonModel->id,
                        'type' => $validated['type'],
                        'previous_date' => $oldDateStr,
                        'new_date' => $newDateStr,
                        'outgoing_resource' => "{$oldFullName} ({$oldPerson->dni})",
                        'incoming_resource' => "{$newFullName} ({$newPerson->dni})",
                        'reason' => $reasonModel->name,
                        'description' => $validated['full_description'],
                        'authorized_by' => $authorName,
                        'substituted_at' => now(),
                    ]);

                    $op->syncCrewAttendances();
                    $affectedCount++;
                }
            }
        });

        if ($affectedCount === 0) {
            $uniqueErrors = array_values(array_unique($skippedErrors));
            if (count($uniqueErrors) > 1) {
                $errMsg = $uniqueErrors[0].' (y en '.(count($uniqueErrors) - 1).' fecha(s) adicional(es) del rango seleccionado). Seleccione un recurso libre o sin cruce de turno.';
            } elseif (count($uniqueErrors) === 1) {
                $errMsg = $uniqueErrors[0].' Seleccione un recurso libre o sin cruce de turno.';
            } else {
                $errMsg = 'No se encontraron programaciones vigentes en el rango y zona indicados que contengan el recurso a reemplazar.';
            }

            return redirect()->route('admin.schedule-changes.index')->with('error', $errMsg);
        }

        return redirect()->route('admin.schedule-changes.index')
            ->with('success', "Cambio masivo aplicado con éxito sobre {$affectedCount} programación(es).");
    }

    /**
     * Devuelve el detalle comparativo de un cambio realizado (Avance 06 - Fila 45).
     */
    public function show(OperationSubstitution $scheduleChange): JsonResponse
    {
        $scheduleChange->load(['operation.shiftModel', 'operation.zoneModel', 'changeReason']);

        $type = mb_strtolower($scheduleChange->type);
        $typeLabel = match ($type) {
            'fecha' => 'Fecha',
            'turno' => 'Turno',
            'vehiculo', 'vehículo' => 'Vehículo',
            'conductor' => 'Conductor',
            'ocupante', 'ayudante', 'personal' => 'Ocupante / Personal',
            default => ucfirst($scheduleChange->type),
        };

        $prevDateFormatted = $scheduleChange->previousDateFormatted();
        $newDateFormatted = $scheduleChange->newDateFormatted();

        $previousValues = $this->parseResourceDetails($type, (string) $scheduleChange->outgoing_resource, $scheduleChange->operation, $prevDateFormatted, 'FECHA PROGRAMADA (ANTES)');
        $newValues = $this->parseResourceDetails($type, (string) $scheduleChange->incoming_resource, $scheduleChange->operation, $newDateFormatted, 'FECHA PROGRAMADA (DESPUÉS)');

        return response()->json([
            'id' => $scheduleChange->id,
            'type' => $type,
            'type_label' => $typeLabel,
            'substituted_at' => $scheduleChange->substituted_at?->format('d/m/Y H:i') ?? $scheduleChange->created_at?->format('d/m/Y H:i') ?? '—',
            'previous_date' => $prevDateFormatted,
            'new_date' => $newDateFormatted,
            'authorized_by' => $scheduleChange->authorized_by ?? 'Supervisor',
            'operation_id' => $scheduleChange->operation_id,
            'operation_code' => $scheduleChange->operation?->code ?? ('#'.$scheduleChange->operation_id),
            'operation_url' => $scheduleChange->operation ? route('admin.operations.show', $scheduleChange->operation) : null,
            'reason' => $scheduleChange->reason,
            'description' => $scheduleChange->description ?: $scheduleChange->reason,
            'previous_values' => $previousValues,
            'new_values' => $newValues,
        ]);
    }

    /**
     * Elimina un registro de cambio de programación.
     */
    public function destroy(OperationSubstitution $scheduleChange): RedirectResponse
    {
        $scheduleChange->delete();

        return redirect()->route('admin.schedule-changes.index')
            ->with('success', 'Registro de cambio eliminado correctamente.');
    }

    /**
     * Extrae campos estructurados (Valores Anteriores vs Valores Nuevos) para el modal de Detalles de Cambio.
     *
     * @return list<array{label: string, value: string, icon: string}>
     */
    private function parseResourceDetails(
        string $type,
        string $resourceText,
        ?Operation $operation,
        string $dateFormatted,
        string $dateLabel,
    ): array {
        if ($type === 'fecha') {
            return [
                ['label' => $dateLabel, 'value' => $dateFormatted, 'icon' => 'bi-calendar-event'],
                ['label' => 'TURNO PROGRAMADO', 'value' => $operation?->shift ?? 'General', 'icon' => 'bi-clock'],
                ['label' => 'ZONA AFECTADA', 'value' => $operation?->zone ?? 'General', 'icon' => 'bi-geo-alt'],
            ];
        }

        if ($type === 'turno') {
            $shiftName = trim(explode('(', $resourceText)[0]);
            $startTime = '06:00:00';
            $endTime = '14:00:00';

            if (preg_match('/\(([^-]+)-\s*([^)]+)\)/', $resourceText, $matches)) {
                $startTime = trim($matches[1]);
                $endTime = trim($matches[2]);
            } else {
                $shiftModel = Shift::where('name', 'like', "%{$shiftName}%")->first();
                if ($shiftModel) {
                    $startTime = $shiftModel->start_time;
                    $endTime = $shiftModel->end_time;
                }
            }

            return [
                ['label' => 'TURNO', 'value' => $shiftName ?: $resourceText, 'icon' => 'bi-clock'],
                ['label' => 'HORARIO (ENTRADA - SALIDA)', 'value' => "{$startTime} - {$endTime}", 'icon' => 'bi-box-arrow-in-right'],
                ['label' => $dateLabel, 'value' => $dateFormatted, 'icon' => 'bi-calendar-event'],
            ];
        }

        if ($type === 'vehiculo' || $type === 'vehículo') {
            $parts = array_map('trim', explode('-', $resourceText, 2));
            $code = $parts[0] ?? $resourceText;
            $plate = $parts[1] ?? 'Asignación directa';

            return [
                ['label' => 'UNIDAD VEHICULAR', 'value' => "{$code} ({$plate})", 'icon' => 'bi-truck'],
                ['label' => 'ZONA AFECTADA', 'value' => $operation?->zone ?? 'General', 'icon' => 'bi-geo-alt'],
                ['label' => $dateLabel, 'value' => $dateFormatted, 'icon' => 'bi-calendar-event'],
            ];
        }

        $roleLabel = $type === 'conductor' ? 'Conductor' : 'Ocupante / Ayudante';
        $zoneText = $operation?->zone ? " · {$operation->zone}" : '';

        return [
            ['label' => 'PERSONAL', 'value' => $resourceText, 'icon' => 'bi-person-badge'],
            ['label' => 'CARGO / ZONA', 'value' => $roleLabel.$zoneText, 'icon' => 'bi-briefcase'],
            ['label' => $dateLabel, 'value' => $dateFormatted, 'icon' => 'bi-calendar-event'],
        ];
    }
}
