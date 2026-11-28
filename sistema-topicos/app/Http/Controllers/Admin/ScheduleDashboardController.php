<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ChangeReason;
use App\Models\Contract;
use App\Models\Operation;
use App\Models\OperationCrew;
use App\Models\OperationSubstitution;
use App\Models\Personnel;
use App\Models\Shift;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ScheduleDashboardController extends Controller
{
    /**
     * Dashboard diario de programaciones (Avance 06 - Fila 40).
     */
    public function index(Request $request): View
    {
        $selectedDate = $request->input('date', today()->format('Y-m-d'));
        $selectedShift = $request->input('shift', '');

        $query = Operation::with(['activeCrews.personnel', 'personnelGroup', 'shiftModel', 'vehicleModel', 'zoneModel'])
            ->whereDate('date', $selectedDate)
            ->whereNotIn('status', [Operation::STATUS_CANCELLED])
            ->orderBy('scheduled_start_time')
            ->orderBy('code');

        if ($selectedShift !== '') {
            $query->where('shift', 'like', "%{$selectedShift}%");
        }

        $operations = $query->get();

        foreach ($operations as $op) {
            $op->syncCrewAttendances();
        }
        $operations->load('activeCrews.personnel');

        $totalSchedules = $operations->count();
        $completedSchedules = 0;
        $incompleteSchedules = 0;
        $missingPersonnelCount = 0;

        $cards = $operations->map(function (Operation $op) use (&$completedSchedules, &$incompleteSchedules, &$missingPersonnelCount) {
            $crews = $op->activeCrews;
            $presentCount = $crews->where('attendance_status', 'asistio')->count();
            $missingInCrew = $crews->where('attendance_status', '!=', 'asistio')->count();

            if ($crews->isEmpty()) {
                $missingInCrew = 3;
            }

            $isComplete = $crews->isNotEmpty()
                && $missingInCrew === 0
                && $op->vehicle_status === 'disponible';

            if ($isComplete) {
                $completedSchedules++;
            } else {
                $incompleteSchedules++;
            }

            $missingPersonnelCount += $missingInCrew;

            $shiftName = $op->shiftModel?->name ?? (explode(' (', (string) $op->shift)[0] ?: $op->shift);
            $groupName = $op->personnelGroup?->name ?? 'SIN GRUPO';
            $vehicleCode = $op->vehicleModel?->code ?? (explode(' -', (string) $op->vehicle)[0] ?: $op->vehicle);

            return [
                'operation' => $op,
                'zone_name' => $op->zone,
                'shift_name' => $shiftName,
                'group_name' => $groupName,
                'vehicle_code' => $vehicleCode,
                'present_count' => $presentCount,
                'missing_count' => $missingInCrew,
                'is_complete' => $isComplete,
                'crews' => $crews,
            ];
        });

        $shifts = Shift::where('status', 1)->orderBy('start_time')->get();
        $changeReasons = ChangeReason::active()->orderBy('name')->get();

        return view('admin.schedules.dashboard', compact(
            'cards',
            'totalSchedules',
            'completedSchedules',
            'incompleteSchedules',
            'missingPersonnelCount',
            'selectedDate',
            'selectedShift',
            'shifts',
            'changeReasons'
        ));
    }

    /**
     * Devuelve los recursos disponibles para el modal "Editor de Programación" (Avance 06 - Fila 41).
     */
    public function editorData(Operation $operation): JsonResponse
    {
        $operation->load(['activeCrews.personnel', 'shiftModel', 'vehicleModel', 'personnelGroup']);
        $dateStr = $operation->date?->format('Y-m-d') ?? today()->format('Y-m-d');

        // Turnos activos
        $shifts = Shift::where('status', 1)->orderBy('start_time')->get()->map(fn (Shift $s) => [
            'id' => $s->id,
            'label' => "{$s->name} ({$s->start_time} - {$s->end_time})",
            'name' => $s->name,
        ])->values();

        // Vehículos ocupados en la misma fecha y turno por otras operaciones
        $busyVehicleIds = Operation::where('id', '!=', $operation->id)
            ->whereDate('date', $dateStr)
            ->where('shift', $operation->shift)
            ->whereNotIn('status', [Operation::STATUS_CANCELLED, Operation::STATUS_FINISHED])
            ->whereNotNull('vehicle_id')
            ->pluck('vehicle_id')
            ->all();

        $vehicles = Vehicle::with('model')
            ->where('status', 1)
            ->where(function ($q) use ($busyVehicleIds, $operation) {
                $q->whereNotIn('id', $busyVehicleIds);
                if ($operation->vehicle_id) {
                    $q->orWhere('id', $operation->vehicle_id);
                }
            })
            ->orderBy('code')
            ->get()
            ->map(fn (Vehicle $v) => [
                'id' => $v->id,
                'label' => "{$v->code} - {$v->name}",
                'plate' => $v->plate,
            ])->values();

        // Personal ocupado en otra operación en la misma fecha y turno
        $busyCrewRecords = OperationCrew::where('is_active', true)
            ->where('operation_id', '!=', $operation->id)
            ->whereHas('operation', function ($q) use ($dateStr, $operation) {
                $q->whereDate('date', $dateStr)
                    ->where('shift', $operation->shift)
                    ->whereNotIn('status', [Operation::STATUS_CANCELLED, Operation::STATUS_FINISHED]);
            })
            ->get();

        $busyPersonnelIds = $busyCrewRecords->pluck('personnel_id')->filter()->all();
        $busyDnis = $busyCrewRecords->pluck('dni')->filter()->all();

        // Asistencias presentes del día en el turno correspondiente (según la última marcación)
        $shiftId = $operation->resolveShiftId();
        $attendancesToday = Attendance::whereDate('date', $dateStr)
            ->when($shiftId, fn ($q) => $q->where('shift_id', $shiftId))
            ->orderByDesc('time')
            ->orderByDesc('id')
            ->get()
            ->unique('personnel_id');

        $presentPersonnelIds = $attendancesToday
            ->filter(fn (Attendance $att) => (int) $att->status === Attendance::STATUS_PRESENT)
            ->pluck('personnel_id')
            ->all();

        $hasAnyContracts = Contract::exists();

        $availablePersonnel = Personnel::with('personnelType')
            ->where('status', Personnel::STATUS_ACTIVE)
            ->notOnVacationOn($dateStr)
            ->when(! empty($busyPersonnelIds), fn ($q) => $q->whereNotIn('id', $busyPersonnelIds))
            ->when(! empty($busyDnis), fn ($q) => $q->whereNotIn('dni', $busyDnis))
            ->when($hasAnyContracts, function ($q) use ($dateStr) {
                $q->whereHas('contracts', function ($cq) use ($dateStr) {
                    $cq->where('status', Contract::STATUS_ACTIVE)
                        ->whereDate('start_date', '<=', $dateStr)
                        ->where(function ($endQ) use ($dateStr) {
                            $endQ->whereNull('end_date')
                                ->orWhereDate('end_date', '>=', $dateStr);
                        });
                });
            })
            ->orderBy('first_name')
            ->get();

        $formatPerson = function (Personnel $p) use ($presentPersonnelIds): array {
            $hasAtt = in_array($p->id, $presentPersonnelIds, true);

            return [
                'id' => $p->id,
                'name' => "{$p->first_name} {$p->last_name}",
                'dni' => $p->dni,
                'role' => $p->personnelType?->name ?? 'Personal',
                'has_attendance' => $hasAtt,
                'label' => "{$p->first_name} {$p->last_name} ({$p->dni})".($hasAtt ? ' - Presente' : ''),
            ];
        };

        $availableDrivers = $availablePersonnel
            ->filter(fn (Personnel $p) => str_contains(mb_strtolower($p->personnelType?->name ?? ''), 'conductor')
                || str_contains(mb_strtolower($p->personnelType?->name ?? ''), 'chofer'))
            ->sortByDesc(fn (Personnel $p) => in_array($p->id, $presentPersonnelIds, true))
            ->map($formatPerson)
            ->values();

        $availableAssistants = $availablePersonnel
            ->filter(fn (Personnel $p) => ! str_contains(mb_strtolower($p->personnelType?->name ?? ''), 'conductor'))
            ->sortByDesc(fn (Personnel $p) => in_array($p->id, $presentPersonnelIds, true))
            ->map($formatPerson)
            ->values();

        $crews = $operation->activeCrews->map(function (OperationCrew $c) {
            $isDriver = str_contains(mb_strtolower($c->role), 'conductor') || str_contains(mb_strtolower($c->role), 'chofer');

            return [
                'id' => $c->id,
                'personnel_id' => $c->personnel_id,
                'person_name' => $c->person_name,
                'dni' => $c->dni,
                'role' => $isDriver ? 'conductor' : 'ayudante',
                'role_label' => $c->role,
                'attendance_status' => $c->attendance_status,
                'is_driver' => $isDriver,
                'display_current' => "{$c->person_name} (".($isDriver ? 'conductor' : 'ayudante').')',
            ];
        })->values();

        $currentShiftLabel = $operation->shiftModel?->name ?? (explode(' (', (string) $operation->shift)[0] ?: $operation->shift);
        $currentVehicleLabel = $operation->vehicleModel
            ? "{$operation->vehicleModel->code} - {$operation->vehicleModel->name}"
            : $operation->vehicle;

        return response()->json([
            'operation' => [
                'id' => $operation->id,
                'code' => $operation->code,
                'date' => $dateStr,
                'date_formatted' => $operation->date?->format('d/m/Y') ?? Carbon::parse($dateStr)->format('d/m/Y'),
                'zone' => $operation->zone,
                'shift_id' => $operation->shift_id,
                'shift_label' => $currentShiftLabel,
                'vehicle_id' => $operation->vehicle_id,
                'vehicle_label' => $currentVehicleLabel,
                'update_url' => route('admin.schedules.dashboard-update', $operation),
                'is_locked' => $operation->isLocked(),
                'locked_message' => $operation->isLocked() ? $operation->lockedMessage() : null,
            ],
            'crews' => $crews,
            'available_shifts' => $shifts,
            'available_vehicles' => $vehicles,
            'available_drivers' => $availableDrivers,
            'available_assistants' => $availableAssistants,
        ]);
    }

    /**
     * Guarda los cambios realizados desde el Editor de Programación del Dashboard (Avance 06 - Fila 41).
     */
    public function updateFromDashboard(Request $request, Operation $operation): RedirectResponse
    {
        if ($operation->isLocked()) {
            return back()->with('error', $operation->lockedMessage());
        }

        $validated = $request->validate([
            'new_date' => ['nullable', 'date'],
            'new_shift_id' => ['nullable', 'integer', 'exists:shifts,id'],
            'new_vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
            'replacements' => ['nullable', 'array'],
            'replacements.*' => ['nullable', 'integer', 'exists:personnels,id'],
            'change_reason_id' => ['required', 'exists:change_reasons,id'],
            'reason_detail' => ['nullable', 'string', 'max:500'],
        ], [
            'change_reason_id.required' => 'Debe seleccionar un motivo del catálogo para registrar el cambio.',
        ]);

        $reasonModel = ChangeReason::findOrFail($validated['change_reason_id']);
        $fullDescription = ! empty($validated['reason_detail'])
            ? "{$reasonModel->name} - ".trim($validated['reason_detail'])
            : $reasonModel->name;
        $authorName = auth()->user()?->name ?? 'Supervisor de Operaciones';
        $dateStr = $operation->date?->format('Y-m-d') ?? today()->format('Y-m-d');
        $targetDateStr = ! empty($validated['new_date'])
            ? Carbon::parse($validated['new_date'])->format('Y-m-d')
            : $dateStr;

        $changesMade = 0;

        DB::transaction(function () use ($operation, $validated, $reasonModel, $fullDescription, $authorName, $dateStr, $targetDateStr, &$changesMade) {
            // 0. Cambio de Fecha (Reprogramación de fecha)
            if ($targetDateStr !== $dateStr) {
                $outgoingDateLabel = Carbon::parse($dateStr)->format('d/m/Y');
                $incomingDateLabel = Carbon::parse($targetDateStr)->format('d/m/Y');

                $operation->update([
                    'date' => $targetDateStr,
                ]);

                OperationSubstitution::create([
                    'operation_id' => $operation->id,
                    'change_reason_id' => $reasonModel->id,
                    'type' => 'fecha',
                    'previous_date' => $dateStr,
                    'new_date' => $targetDateStr,
                    'outgoing_resource' => $outgoingDateLabel,
                    'incoming_resource' => $incomingDateLabel,
                    'reason' => $reasonModel->name,
                    'description' => $fullDescription,
                    'authorized_by' => $authorName,
                    'substituted_at' => now(),
                ]);

                $changesMade++;
            }

            // 1. Cambio de Turno
            if (! empty($validated['new_shift_id']) && (int) $validated['new_shift_id'] !== (int) $operation->shift_id) {
                $newShift = Shift::findOrFail($validated['new_shift_id']);
                $outgoingShift = $operation->shift;
                $incomingShift = "{$newShift->name} ({$newShift->start_time} - {$newShift->end_time})";

                if ($outgoingShift !== $incomingShift) {
                    $operation->update([
                        'shift_id' => $newShift->id,
                        'shift' => $incomingShift,
                        'scheduled_start_time' => substr($newShift->start_time, 0, 5),
                        'scheduled_end_time' => substr($newShift->end_time, 0, 5),
                    ]);

                    OperationSubstitution::create([
                        'operation_id' => $operation->id,
                        'change_reason_id' => $reasonModel->id,
                        'type' => 'turno',
                        'previous_date' => $dateStr,
                        'new_date' => $targetDateStr,
                        'outgoing_resource' => $outgoingShift,
                        'incoming_resource' => $incomingShift,
                        'reason' => $reasonModel->name,
                        'description' => $fullDescription,
                        'authorized_by' => $authorName,
                        'substituted_at' => now(),
                    ]);

                    $changesMade++;
                }
            }

            // 2. Cambio de Vehículo
            if (! empty($validated['new_vehicle_id']) && (int) $validated['new_vehicle_id'] !== (int) $operation->vehicle_id) {
                $newVeh = Vehicle::findOrFail($validated['new_vehicle_id']);
                $outgoingVeh = $operation->vehicle;
                $incomingVeh = "{$newVeh->code} - {$newVeh->plate}";

                if ($outgoingVeh !== $incomingVeh) {
                    $operation->update([
                        'vehicle_id' => $newVeh->id,
                        'vehicle' => $incomingVeh,
                        'vehicle_status' => 'disponible',
                    ]);

                    OperationSubstitution::create([
                        'operation_id' => $operation->id,
                        'change_reason_id' => $reasonModel->id,
                        'type' => 'vehiculo',
                        'previous_date' => $dateStr,
                        'new_date' => $targetDateStr,
                        'outgoing_resource' => $outgoingVeh,
                        'incoming_resource' => $incomingVeh,
                        'reason' => $reasonModel->name,
                        'description' => $fullDescription,
                        'authorized_by' => $authorName,
                        'substituted_at' => now(),
                    ]);

                    $changesMade++;
                }
            }

            // 3. Cambio de Personal (Conductor / Ayudantes)
            if (! empty($validated['replacements']) && is_array($validated['replacements'])) {
                foreach ($validated['replacements'] as $crewId => $newPersonnelId) {
                    if (empty($newPersonnelId)) {
                        continue;
                    }

                    $crewMember = OperationCrew::where('operation_id', $operation->id)
                        ->where('id', $crewId)
                        ->where('is_active', true)
                        ->first();

                    if (! $crewMember) {
                        continue;
                    }

                    $newPerson = Personnel::findOrFail($newPersonnelId);
                    if ($newPerson->isOnVacationOn($targetDateStr)) {
                        continue;
                    }

                    $newFullName = "{$newPerson->first_name} {$newPerson->last_name}";
                    if ($crewMember->personnel_id === $newPerson->id || $crewMember->dni === $newPerson->dni) {
                        continue;
                    }

                    $outgoingPerson = $crewMember->dni
                        ? "{$crewMember->person_name} ({$crewMember->dni})"
                        : $crewMember->person_name;
                    $incomingPerson = "{$newFullName} ({$newPerson->dni})";

                    $isDriver = str_contains(mb_strtolower($crewMember->role), 'conductor')
                        || str_contains(mb_strtolower($crewMember->role), 'chofer');

                    $crewMember->update(['is_active' => false]);

                    OperationCrew::create([
                        'operation_id' => $operation->id,
                        'personnel_id' => $newPerson->id,
                        'person_name' => $newFullName,
                        'dni' => $newPerson->dni,
                        'role' => $crewMember->role,
                        'attendance_status' => 'asistio',
                        'is_active' => true,
                        'notes' => 'Reemplazo desde Dashboard: '.$fullDescription,
                    ]);

                    OperationSubstitution::create([
                        'operation_id' => $operation->id,
                        'change_reason_id' => $reasonModel->id,
                        'type' => $isDriver ? 'conductor' : 'ocupante',
                        'previous_date' => $dateStr,
                        'new_date' => $targetDateStr,
                        'outgoing_resource' => $outgoingPerson,
                        'incoming_resource' => $incomingPerson,
                        'reason' => $reasonModel->name,
                        'description' => $fullDescription,
                        'authorized_by' => $authorName,
                        'substituted_at' => now(),
                    ]);

                    $changesMade++;
                }
            }

            if ($changesMade > 0) {
                $operation->update(['status' => Operation::STATUS_RESCHEDULED]);
            }
        });

        if ($changesMade === 0) {
            return redirect()->route('admin.schedules.dashboard', ['date' => $dateStr])
                ->with('error', 'No se seleccionó ningún cambio nuevo para aplicar en la programación.');
        }

        return redirect()->route('admin.schedules.dashboard', ['date' => $targetDateStr])
            ->with('success', "Programación {$operation->code} actualizada y marcada como Reprogramada ({$changesMade} cambio(s) registrado(s)).");
    }
}
