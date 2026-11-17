<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\Operation;
use App\Models\OperationCrew;
use App\Models\OperationSubstitution;
use App\Models\Personnel;
use App\Models\PersonnelGroup;
use App\Models\PersonnelType;
use App\Models\Shift;
use App\Models\Vacation;
use App\Models\Vehicle;
use App\Models\Zone;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    /**
     * Mapeo de ISO day of week a nombres en español.
     */
    protected const ISO_DAYS = [
        1 => 'lunes',
        2 => 'martes',
        3 => 'miercoles',
        4 => 'jueves',
        5 => 'viernes',
        6 => 'sabado',
        7 => 'domingo',
    ];

    /**
     * Normaliza el nombre del día para evitar problemas de tildes.
     */
    public static function normalizeDay(string $day): string
    {
        $day = mb_strtolower(trim($day));
        $replacements = [
            'á' => 'a',
            'é' => 'e',
            'í' => 'i',
            'ó' => 'o',
            'ú' => 'u',
        ];

        return strtr($day, $replacements);
    }

    /**
     * Listado de programaciones diarias (Avance 05 / SCRUM #32).
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $query = Operation::with(['activeCrews', 'substitutions', 'personnelGroup', 'shiftModel'])
                ->orderByDesc('date')
                ->orderBy('scheduled_start_time');

            if ($request->filled('start_date') && $request->filled('end_date')) {
                $query->whereBetween('date', [$request->start_date, $request->end_date]);
            } elseif ($request->filled('start_date')) {
                $query->whereDate('date', '>=', $request->start_date);
            } elseif ($request->filled('end_date')) {
                $query->whereDate('date', '<=', $request->end_date);
            }

            if ($request->filled('shift')) {
                $query->where('shift', 'like', "%{$request->shift}%");
            }

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            if ($request->filled('zone')) {
                $query->where('zone', 'like', "%{$request->zone}%");
            }

            $operations = $query->get();

            $data = $operations->map(function (Operation $op) {
                $driver = $op->driverCrew();
                $driverName = $driver ? $driver->person_name : '—';
                $assistantsName = $op->assistantsText() ?: '—';

                $statusLabel = match ($op->status) {
                    Operation::STATUS_RESCHEDULED => 'Reprogramado',
                    Operation::STATUS_SCHEDULED => 'Programado',
                    Operation::STATUS_IN_PROGRESS => 'En Recorrido',
                    Operation::STATUS_FINISHED => 'Finalizada',
                    Operation::STATUS_CANCELLED => 'Cancelada',
                    default => ucfirst(strtolower($op->status)),
                };

                $statusBadge = match ($op->status) {
                    Operation::STATUS_RESCHEDULED => '<span class="badge bg-warning text-dark px-2 py-1"><i class="bi bi-arrow-repeat me-1"></i>Reprogramado</span>',
                    Operation::STATUS_SCHEDULED => '<span class="badge bg-primary px-2 py-1"><i class="bi bi-calendar-check me-1"></i>Programado</span>',
                    Operation::STATUS_IN_PROGRESS => '<span class="badge bg-info text-dark px-2 py-1"><i class="bi bi-truck me-1"></i>En Recorrido</span>',
                    Operation::STATUS_FINISHED => '<span class="badge bg-success px-2 py-1"><i class="bi bi-check-circle me-1"></i>Finalizada</span>',
                    Operation::STATUS_CANCELLED => '<span class="badge bg-danger px-2 py-1"><i class="bi bi-x-circle me-1"></i>Cancelada</span>',
                    default => '<span class="badge bg-secondary px-2 py-1">'.$statusLabel.'</span>',
                };

                $shiftName = $op->shiftModel?->name ?? (explode(' (', (string) $op->shift)[0] ?? $op->shift);

                $actionsHtml = '<div class="d-flex justify-content-end gap-1">'.
                    '<a href="'.route('admin.operations.show', $op).'" class="btn btn-sm btn-outline-secondary" title="Ver Detalle de Operación (Planificado vs Ejecutado)">'.
                        '<i class="bi bi-file-earmark-bar-graph"></i>'.
                    '</a>'.
                    '<button type="button" class="btn btn-sm btn-outline-info btn-view-group" data-id="'.$op->id.'" title="Detalles del Grupo">'.
                        '<i class="bi bi-eye"></i>'.
                    '</button>'.
                    '<button type="button" class="btn btn-sm btn-outline-primary btn-modify-schedule" data-id="'.$op->id.'" title="Modificar Programación">'.
                        '<i class="bi bi-pencil-square"></i>'.
                    '</button>'.
                '</div>';

                return [
                    'id' => $op->id,
                    'code' => $op->code,
                    'date' => $op->date?->format('d/m/Y'),
                    'date_sort' => $op->date?->format('Y-m-d'),
                    'status' => $op->status,
                    'status_label' => $statusLabel,
                    'status_badge' => $statusBadge,
                    'zone' => $op->zone,
                    'shift' => $shiftName,
                    'vehicle' => $op->vehicle,
                    'driver' => $driverName,
                    'assistants' => $assistantsName,
                    'group_name' => $op->personnelGroup?->name ?? 'Grupo Operativo',
                    'actions' => $actionsHtml,
                ];
            });

            return response()->json(['data' => $data]);
        }

        $shifts = Shift::active()->orderBy('name')->get();
        $zones = Zone::active()->orderBy('name')->get();

        $statuses = [
            Operation::STATUS_SCHEDULED => 'Programado',
            Operation::STATUS_RESCHEDULED => 'Reprogramado',
            Operation::STATUS_IN_PROGRESS => 'En Recorrido',
            Operation::STATUS_FINISHED => 'Finalizada',
            Operation::STATUS_CANCELLED => 'Cancelada',
        ];

        return view('admin.schedules.index', compact('shifts', 'zones', 'statuses'));
    }

    /**
     * Pantalla de Programación Masiva (Avance 05 / Guía Mg. Miguel Díaz Vidarte).
     */
    public function massive(): View
    {
        $shifts = Shift::active()->orderBy('name')->get();
        $zones = Zone::active()->orderBy('name')->get();
        $vehicles = Vehicle::where('status', Vehicle::STATUS_ACTIVE)->orderBy('code')->get();

        $drivers = Personnel::active()
            ->whereHas('personnelType', fn ($q) => $q->where('name', PersonnelType::DRIVER_NAME))
            ->orderBy('first_name')
            ->get();

        $assistants = Personnel::active()
            ->whereHas('personnelType', fn ($q) => $q->where('name', 'Ayudante'))
            ->orderBy('first_name')
            ->get();

        $groups = PersonnelGroup::active()
            ->with(['shift', 'zone', 'vehicle', 'driver', 'assistant1', 'assistant2'])
            ->orderBy('name')
            ->get();

        $currentYear = (int) now()->format('Y');
        $holidays = Holiday::active()
            ->whereYear('date', $currentYear)
            ->orderBy('date')
            ->get();

        return view('admin.schedules.massive', compact(
            'shifts',
            'zones',
            'vehicles',
            'drivers',
            'assistants',
            'groups',
            'holidays'
        ));
    }

    /**
     * Valida disponibilidad e inconsistencias para programación masiva (AJAX).
     */
    public function validateMassive(Request $request): JsonResponse
    {
        $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'con_descanso_feriados' => ['nullable', 'boolean'],
            'groups' => ['nullable', 'array'],
        ]);

        $startDate = Carbon::parse($request->start_date)->startOfDay();
        $endDate = Carbon::parse($request->end_date)->endOfDay();
        $conDescanso = filter_var($request->con_descanso_feriados, FILTER_VALIDATE_BOOLEAN);

        // Feriados en el rango
        $holidays = Holiday::active()
            ->whereBetween('date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->orderBy('date')
            ->get();

        $holidayDates = $holidays->map(fn ($h) => $h->date->format('Y-m-d'))->toArray();

        $groups = PersonnelGroup::active()
            ->with(['shift', 'zone', 'vehicle', 'driver', 'assistant1', 'assistant2'])
            ->get();

        $groupsValidation = [];
        $errorList = [];
        $warningList = [];
        // Días calendario del rango (entero: con endOfDay, diffInDays devolvía 6.99… y salía "5.99 días no cubiertos").
        $totalDays = (int) $startDate->copy()->startOfDay()->diffInDays($endDate->copy()->startOfDay()) + 1;

        // Estructuras para detectar cruces de chofer o ayudante en el mismo día y turno
        // [date][shift_id][person_id] = [group_names]
        $personnelScheduleMap = [];

        // Precargar asignaciones de la petición (si el usuario cambió conductor o ayudantes en la pantalla)
        $overrideGroups = $request->input('groups', []);

        foreach ($groups as $group) {
            $gId = $group->id;
            $driverId = isset($overrideGroups[$gId]['driver_id']) ? (int) $overrideGroups[$gId]['driver_id'] : $group->driver_id;
            $asst1Id = isset($overrideGroups[$gId]['assistant1_id']) ? (int) $overrideGroups[$gId]['assistant1_id'] : $group->assistant1_id;
            $asst2Id = isset($overrideGroups[$gId]['assistant2_id']) && ! empty($overrideGroups[$gId]['assistant2_id'])
                ? (int) $overrideGroups[$gId]['assistant2_id']
                : $group->assistant2_id;

            $groupWorkDays = array_map([self::class, 'normalizeDay'], $group->work_days ?? []);

            $coveredDaysCount = 0;
            $groupError = false;
            $groupWarning = false;

            $period = CarbonPeriod::create($startDate, $endDate);
            foreach ($period as $date) {
                $dateStr = $date->format('Y-m-d');
                $iso = $date->dayOfWeekIso;
                $dayName = self::ISO_DAYS[$iso] ?? '';

                if (in_array(self::normalizeDay($dayName), $groupWorkDays, true)) {
                    if ($conDescanso && in_array($dateStr, $holidayDates, true)) {
                        continue;
                    }

                    $coveredDaysCount++;

                    // Registrar para detección de choques
                    $shiftId = $group->shift_id;

                    if ($driverId) {
                        $personnelScheduleMap[$dateStr][$shiftId][$driverId][] = $group->name;
                    }
                    if ($asst1Id) {
                        $personnelScheduleMap[$dateStr][$shiftId][$asst1Id][] = $group->name;
                    }
                    if ($asst2Id) {
                        $personnelScheduleMap[$dateStr][$shiftId][$asst2Id][] = $group->name;
                    }
                }
            }

            $uncoveredCount = max(0, $totalDays - $coveredDaysCount);
            $workDaysLabel = implode(', ', array_map('ucfirst', $group->work_days ?? []));

            $groupsValidation[$gId] = [
                'group_id' => $gId,
                'group_name' => $group->name,
                'zone_name' => $group->zone?->name,
                'shift_name' => $group->shift?->name,
                'driver_id' => $driverId,
                'assistant1_id' => $asst1Id,
                'assistant2_id' => $asst2Id,
                'has_error' => false,
                'has_warning' => false,
                'driver_status' => 'ok',
                'driver_feedback' => 'Conductor disponible para el período',
                'assistant1_status' => 'ok',
                'assistant1_feedback' => 'Ayudante 1 disponible para el período',
                'assistant2_status' => 'ok',
                'assistant2_feedback' => $asst2Id ? 'Ayudante 2 disponible para el período' : '',
                'uncovered_days' => $uncoveredCount,
                'uncovered_days_text' => "{$uncoveredCount} días no cubiertos (El grupo solo trabaja {$workDaysLabel})",
            ];
        }

        // Revisar conflictos de vacaciones y cruces entre grupos
        foreach ($groups as $group) {
            $gId = $group->id;
            $driverId = $groupsValidation[$gId]['driver_id'];
            $asst1Id = $groupsValidation[$gId]['assistant1_id'];
            $asst2Id = $groupsValidation[$gId]['assistant2_id'];
            $groupWorkDays = array_map([self::class, 'normalizeDay'], $group->work_days ?? []);

            // 1. Vacaciones del conductor
            if ($driverId) {
                $driver = Personnel::find($driverId);
                $driverName = $driver ? "{$driver->first_name} {$driver->last_name}" : 'Conductor';

                $vacation = Vacation::where('personnel_id', $driverId)
                    ->approved()
                    ->where('start_date', '<=', $endDate->format('Y-m-d'))
                    ->where('end_date', '>=', $startDate->format('Y-m-d'))
                    ->first();

                if ($vacation) {
                    $groupsValidation[$gId]['has_error'] = true;
                    $groupsValidation[$gId]['driver_status'] = 'error';
                    $msg = "Conductor {$driverName}: En vacaciones del {$vacation->start_date->format('d/m/Y')} al {$vacation->end_date->format('d/m/Y')}.";
                    $groupsValidation[$gId]['driver_feedback'] = $msg;
                    $errorList[] = "[{$group->name}] {$msg}";
                }
            }

            // 2. Cruces de chofer en otros grupos el mismo día y turno
            $period = CarbonPeriod::create($startDate, $endDate);
            $driverClashes = [];
            foreach ($period as $date) {
                $dateStr = $date->format('Y-m-d');
                $iso = $date->dayOfWeekIso;
                $dayName = self::ISO_DAYS[$iso] ?? '';

                if (in_array(self::normalizeDay($dayName), $groupWorkDays, true)) {
                    if ($conDescanso && in_array($dateStr, $holidayDates, true)) {
                        continue;
                    }
                    $shiftId = $group->shift_id;
                    if ($driverId && isset($personnelScheduleMap[$dateStr][$shiftId][$driverId])) {
                        $assignedGroups = array_unique($personnelScheduleMap[$dateStr][$shiftId][$driverId]);
                        if (count($assignedGroups) > 1) {
                            $driverClashes[] = $date->format('d/m/Y');
                        }
                    }
                }
            }

            if (! empty($driverClashes)) {
                $groupsValidation[$gId]['has_error'] = true;
                $groupsValidation[$gId]['driver_status'] = 'error';
                $sampleDates = implode(', ', array_slice($driverClashes, 0, 3));
                if (count($driverClashes) > 3) {
                    $sampleDates .= ' (+'.(count($driverClashes) - 3).' más)';
                }
                $driver = Personnel::find($driverId);
                $driverName = $driver ? "{$driver->first_name} {$driver->last_name}" : 'Conductor';
                $msg = "Conductor {$driverName}: Ya programado en {$sampleDates} en otro grupo con el mismo turno.";
                $groupsValidation[$gId]['driver_feedback'] = $msg;
                $errorList[] = "[{$group->name}] {$msg}";
            }

            // 3. Cruces y vacaciones para ayudante 1
            if ($asst1Id) {
                $asst1 = Personnel::find($asst1Id);
                $asst1Name = $asst1 ? "{$asst1->first_name} {$asst1->last_name}" : 'Ayudante 1';

                $vacation = Vacation::where('personnel_id', $asst1Id)
                    ->approved()
                    ->where('start_date', '<=', $endDate->format('Y-m-d'))
                    ->where('end_date', '>=', $startDate->format('Y-m-d'))
                    ->first();

                if ($vacation) {
                    $groupsValidation[$gId]['has_error'] = true;
                    $groupsValidation[$gId]['assistant1_status'] = 'error';
                    $msg = "Ayudante 1 {$asst1Name}: En vacaciones del {$vacation->start_date->format('d/m/Y')} al {$vacation->end_date->format('d/m/Y')}.";
                    $groupsValidation[$gId]['assistant1_feedback'] = $msg;
                    $errorList[] = "[{$group->name}] {$msg}";
                }
            }

            // 4. Cruces de ayudante 1
            $asst1Clashes = [];
            foreach ($period as $date) {
                $dateStr = $date->format('Y-m-d');
                $iso = $date->dayOfWeekIso;
                $dayName = self::ISO_DAYS[$iso] ?? '';

                if (in_array(self::normalizeDay($dayName), $groupWorkDays, true)) {
                    if ($conDescanso && in_array($dateStr, $holidayDates, true)) {
                        continue;
                    }
                    $shiftId = $group->shift_id;
                    if ($asst1Id && isset($personnelScheduleMap[$dateStr][$shiftId][$asst1Id])) {
                        $assignedGroups = array_unique($personnelScheduleMap[$dateStr][$shiftId][$asst1Id]);
                        if (count($assignedGroups) > 1) {
                            $asst1Clashes[] = $date->format('d/m/Y');
                        }
                    }
                }
            }

            if (! empty($asst1Clashes)) {
                $groupsValidation[$gId]['has_error'] = true;
                $groupsValidation[$gId]['assistant1_status'] = 'error';
                $sampleDates = implode(', ', array_slice($asst1Clashes, 0, 3));
                if (count($asst1Clashes) > 3) {
                    $sampleDates .= ' (+'.(count($asst1Clashes) - 3).' más)';
                }
                $asst1 = Personnel::find($asst1Id);
                $asst1Name = $asst1 ? "{$asst1->first_name} {$asst1->last_name}" : 'Ayudante 1';
                $msg = "Ayudante 1 {$asst1Name}: Ya programado en {$sampleDates} en otro grupo.";
                $groupsValidation[$gId]['assistant1_feedback'] = $msg;
                $errorList[] = "[{$group->name}] {$msg}";
            }

            // 5. Ayudante 2
            if ($asst2Id) {
                $asst2 = Personnel::find($asst2Id);
                $asst2Name = $asst2 ? "{$asst2->first_name} {$asst2->last_name}" : 'Ayudante 2';

                $vacation = Vacation::where('personnel_id', $asst2Id)
                    ->approved()
                    ->where('start_date', '<=', $endDate->format('Y-m-d'))
                    ->where('end_date', '>=', $startDate->format('Y-m-d'))
                    ->first();

                if ($vacation) {
                    $groupsValidation[$gId]['has_error'] = true;
                    $groupsValidation[$gId]['assistant2_status'] = 'error';
                    $msg = "Ayudante 2 {$asst2Name}: En vacaciones del {$vacation->start_date->format('d/m/Y')} al {$vacation->end_date->format('d/m/Y')}.";
                    $groupsValidation[$gId]['assistant2_feedback'] = $msg;
                    $errorList[] = "[{$group->name}] {$msg}";
                }
            }

            // 6. Verificar asistencias/inasistencias registradas en Control de Asistencias para este turno y rango
            $checkMemberAttendance = function (?int $personId, string $roleLabel, string $statusKey, string $feedbackKey) use (
                $group, $gId, $period, $groupWorkDays, $conDescanso, $holidayDates, &$groupsValidation, &$warningList, $personnelScheduleMap
            ): void {
                if (! $personId) {
                    return;
                }

                $person = Personnel::find($personId);
                $personName = $person ? "{$person->first_name} {$person->last_name}" : $roleLabel;
                $absentDates = [];
                $doubleShiftDates = [];

                foreach ($period as $date) {
                    $dateStr = $date->format('Y-m-d');
                    $iso = $date->dayOfWeekIso;
                    $dayName = self::ISO_DAYS[$iso] ?? '';

                    if (! in_array(self::normalizeDay($dayName), $groupWorkDays, true)) {
                        continue;
                    }
                    if ($conDescanso && in_array($dateStr, $holidayDates, true)) {
                        continue;
                    }

                    $latestAtt = Attendance::where('personnel_id', $personId)
                        ->whereDate('date', $dateStr)
                        ->when($group->shift_id, fn ($q) => $q->where('shift_id', $group->shift_id))
                        ->orderByDesc('time')
                        ->orderByDesc('id')
                        ->first();

                    if ($latestAtt && (int) $latestAtt->status === Attendance::STATUS_ABSENT) {
                        $absentDates[] = $date->format('d/m/Y');
                    }

                    // Detectar si el trabajador tiene asignado otro turno distinto el mismo día (ej. Mañana y Noche)
                    if (isset($personnelScheduleMap[$dateStr])) {
                        $shiftsOnDay = array_keys(array_filter(
                            $personnelScheduleMap[$dateStr],
                            fn ($byPerson) => ! empty($byPerson[$personId])
                        ));
                        if (count($shiftsOnDay) > 1) {
                            $doubleShiftDates[] = $date->format('d/m/Y');
                        }
                    }
                }

                if (! empty($absentDates) && $groupsValidation[$gId][$statusKey] !== 'error') {
                    $groupsValidation[$gId]['has_warning'] = true;
                    $groupsValidation[$gId][$statusKey] = 'warning';
                    $sample = implode(', ', array_slice($absentDates, 0, 3));
                    $msg = "{$roleLabel} {$personName}: Registra inasistencia (Ausente) el {$sample} en {$group->shift?->name}.";
                    $groupsValidation[$gId][$feedbackKey] = $msg;
                    $warningList[] = "[{$group->name}] {$msg}";
                } elseif (! empty($doubleShiftDates) && $groupsValidation[$gId][$statusKey] === 'ok') {
                    $groupsValidation[$gId]['has_warning'] = true;
                    $sample = implode(', ', array_slice($doubleShiftDates, 0, 3));
                    $msg = "{$roleLabel} {$personName}: Programado en más de un turno el {$sample} (deberá volver a marcar asistencia en cada turno).";
                    $groupsValidation[$gId][$feedbackKey] = $msg;
                    $warningList[] = "[{$group->name}] {$msg}";
                }
            };

            $checkMemberAttendance($driverId, 'Conductor', 'driver_status', 'driver_feedback');
            $checkMemberAttendance($asst1Id, 'Ayudante 1', 'assistant1_status', 'assistant1_feedback');
            $checkMemberAttendance($asst2Id, 'Ayudante 2', 'assistant2_status', 'assistant2_feedback');

            // 7. Advertencias: Operaciones ya existentes en el rango para este grupo/zona
            $existingOps = Operation::where('zone', $group->zone?->name)
                ->whereDate('date', '>=', $startDate->format('Y-m-d'))
                ->whereDate('date', '<=', $endDate->format('Y-m-d'))
                ->pluck('date')
                ->map(fn ($d) => $d->format('d/m/Y'))
                ->toArray();

            if (! empty($existingOps)) {
                $groupsValidation[$gId]['has_warning'] = true;
                $sample = implode(', ', array_slice($existingOps, 0, 4));
                if (count($existingOps) > 4) {
                    $sample .= ' (+'.(count($existingOps) - 4).' más)';
                }
                $warningList[] = "Programaciones existentes para {$group->name} ({$group->zone?->name}): {$sample} (Serán actualizadas).";
            }
        }

        $holidaysFound = $holidays->map(fn ($h) => [
            'date' => $h->date->format('d/m/Y'),
            'name' => $h->description,
        ])->toArray();

        return response()->json([
            'is_valid' => empty($errorList),
            'holidays_found' => $holidaysFound,
            'groups_validation' => $groupsValidation,
            'summary' => [
                'errors_count' => count($errorList),
                'warnings_count' => count($warningList),
                'error_list' => $errorList,
                'warning_list' => $warningList,
            ],
        ]);
    }

    /**
     * Guarda la Programación Masiva generando las operaciones diarias.
     */
    public function storeMassive(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'con_descanso_feriados' => ['nullable'],
            'groups' => ['required', 'array', 'min:1'],
            'groups.*.group_id' => ['required', 'exists:personnel_groups,id'],
            'groups.*.driver_id' => ['required', 'exists:personnels,id'],
            'groups.*.assistant1_id' => ['required', 'exists:personnels,id'],
            'groups.*.assistant2_id' => ['nullable', 'exists:personnels,id'],
        ], [
            'start_date.required' => 'La fecha de inicio es obligatoria.',
            'end_date.required' => 'La fecha de fin es obligatoria.',
            'groups.required' => 'Debe haber al menos un grupo de trabajo a programar.',
        ]);

        $startDate = Carbon::parse($validated['start_date'])->startOfDay();
        $endDate = Carbon::parse($validated['end_date'])->endOfDay();
        $conDescanso = $request->boolean('con_descanso_feriados');

        // Obtener feriados en el rango
        $holidayDates = Holiday::active()
            ->whereBetween('date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->pluck('date')
            ->map(fn ($d) => $d->format('Y-m-d'))
            ->toArray();

        $createdCount = 0;
        $updatedCount = 0;

        DB::transaction(function () use ($startDate, $endDate, $conDescanso, $holidayDates, $validated, &$createdCount, &$updatedCount) {
            $period = CarbonPeriod::create($startDate, $endDate);

            foreach ($validated['groups'] as $groupData) {
                $group = PersonnelGroup::with(['shift', 'zone', 'vehicle'])->find($groupData['group_id']);
                if (! $group) {
                    continue;
                }

                $driver = Personnel::find($groupData['driver_id']);
                $asst1 = Personnel::find($groupData['assistant1_id']);
                $asst2 = ! empty($groupData['assistant2_id']) ? Personnel::find($groupData['assistant2_id']) : null;

                $groupWorkDays = array_map([self::class, 'normalizeDay'], $group->work_days ?? []);

                foreach ($period as $date) {
                    $dateStr = $date->format('Y-m-d');
                    $iso = $date->dayOfWeekIso;
                    $dayName = self::ISO_DAYS[$iso] ?? '';

                    // Solo programar si el día corresponde a los días de trabajo del grupo
                    if (! in_array(self::normalizeDay($dayName), $groupWorkDays, true)) {
                        continue;
                    }

                    // Descanso en feriado
                    if ($conDescanso && in_array($dateStr, $holidayDates, true)) {
                        continue;
                    }

                    $shiftName = $group->shift ? "{$group->shift->name} ({$group->shift->start_time} - {$group->shift->end_time})" : 'General';
                    $vehicleName = $group->vehicle ? ($group->vehicle->code.' - '.$group->vehicle->plate) : 'Vehículo Asignado';
                    $zoneName = $group->zone?->name ?? 'Zona General';

                    // Buscar si ya existe una operación para este día y grupo/zona
                    // whereDate: compara solo la fecha (en SQLite la columna guarda también la hora y no coincidía).
                    $operation = Operation::whereDate('date', $dateStr)
                        ->where(function ($q) use ($group, $zoneName) {
                            $q->where('personnel_group_id', $group->id)
                                ->orWhere('zone', $zoneName);
                        })
                        ->where('shift', $shiftName)
                        ->first();

                    if ($operation) {
                        // No sobrescribir operaciones en curso o finalizadas
                        if (in_array($operation->status, [Operation::STATUS_IN_PROGRESS, Operation::STATUS_FINISHED], true)) {
                            continue;
                        }

                        $operation->update([
                            'personnel_group_id' => $group->id,
                            'shift_id' => $group->shift_id,
                            'zone_id' => $group->zone_id,
                            'vehicle_id' => $group->vehicle_id,
                            'vehicle' => $vehicleName,
                            'vehicle_status' => 'disponible',
                            'scheduled_start_time' => $group->shift?->start_time ? substr($group->shift->start_time, 0, 5) : '06:00',
                            'scheduled_end_time' => $group->shift?->end_time ? substr($group->shift->end_time, 0, 5) : '14:00',
                            'status' => Operation::STATUS_SCHEDULED,
                        ]);

                        $updatedCount++;
                    } else {
                        $operation = Operation::create([
                            'personnel_group_id' => $group->id,
                            'date' => $dateStr,
                            'shift' => $shiftName,
                            'shift_id' => $group->shift_id,
                            'zone' => $zoneName,
                            'zone_id' => $group->zone_id,
                            'route_name' => "Recorrido {$zoneName}",
                            'vehicle' => $vehicleName,
                            'vehicle_id' => $group->vehicle_id,
                            'vehicle_status' => 'disponible',
                            'status' => Operation::STATUS_SCHEDULED,
                            'scheduled_start_time' => $group->shift?->start_time ? substr($group->shift->start_time, 0, 5) : '06:00',
                            'scheduled_end_time' => $group->shift?->end_time ? substr($group->shift->end_time, 0, 5) : '14:00',
                        ]);

                        $createdCount++;
                    }

                    // Sincronizar tripulación (OperationCrew)
                    $operation->crews()->delete();

                    if ($driver) {
                        OperationCrew::create([
                            'operation_id' => $operation->id,
                            'personnel_id' => $driver->id,
                            'person_name' => "{$driver->first_name} {$driver->last_name}",
                            'dni' => $driver->dni,
                            'role' => 'Conductor',
                            'attendance_status' => 'asistio',
                            'is_active' => true,
                        ]);
                    }

                    if ($asst1) {
                        OperationCrew::create([
                            'operation_id' => $operation->id,
                            'personnel_id' => $asst1->id,
                            'person_name' => "{$asst1->first_name} {$asst1->last_name}",
                            'dni' => $asst1->dni,
                            'role' => 'Ayudante',
                            'attendance_status' => 'asistio',
                            'is_active' => true,
                        ]);
                    }

                    if ($asst2) {
                        OperationCrew::create([
                            'operation_id' => $operation->id,
                            'personnel_id' => $asst2->id,
                            'person_name' => "{$asst2->first_name} {$asst2->last_name}",
                            'dni' => $asst2->dni,
                            'role' => 'Ayudante',
                            'attendance_status' => 'asistio',
                            'is_active' => true,
                        ]);
                    }

                    // Sincronizar asistencia real por fecha y turno (refleja asistencias/faltas y doble turno)
                    $operation->syncCrewAttendances();
                }
            }
        });

        $totalOps = $createdCount + $updatedCount;
        $message = "Programación masiva generada exitosamente: {$totalOps} programaciones procesadas ({$createdCount} nuevas, {$updatedCount} actualizadas) para el rango {$startDate->format('d/m/Y')} al {$endDate->format('d/m/Y')}.";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'redirect' => route('admin.schedules.index'),
            ]);
        }

        return redirect()->route('admin.schedules.index')->with('success', $message);
    }

    /**
     * Muestra la información del grupo y el historial de cambios (Avance 05 / 3) Detalles del Grupo).
     */
    public function groupDetails(Operation $operation): JsonResponse
    {
        $operation->load(['activeCrews', 'substitutions', 'personnelGroup']);

        $crews = $operation->activeCrews->map(fn (OperationCrew $c) => [
            'role' => $c->role,
            'person_name' => $c->person_name,
            'dni' => $c->dni,
        ]);

        $history = $operation->substitutions->map(fn (OperationSubstitution $s) => [
            'date' => $s->substituted_at ? $s->substituted_at->format('d/m/Y H:i') : $s->created_at?->format('d/m/Y H:i'),
            'type' => $s->type,
            'previous_date' => $s->previousDateFormatted(),
            'new_date' => $s->newDateFormatted(),
            'outgoing' => $s->outgoing_resource,
            'incoming' => $s->incoming_resource,
            'reason' => $s->reason,
            'description' => $s->description,
            'authorized_by' => $s->authorized_by ?? 'Supervisor',
        ]);

        return response()->json([
            'operation' => [
                'id' => $operation->id,
                'code' => $operation->code,
                'date' => $operation->date?->format('d/m/Y'),
                'status' => $operation->status,
                'zone' => $operation->zone,
                'shift' => $operation->shift,
                'vehicle' => $operation->vehicle,
                'group_name' => $operation->personnelGroup?->name ?? 'Grupo Operativo',
                'detail_url' => route('admin.operations.show', $operation),
            ],
            'crews' => $crews,
            'history' => $history,
        ]);
    }

    /**
     * Carga los datos para el modal de Modificar Programación (Avance 05 / 2) Modificar Programación).
     */
    public function modifyData(Operation $operation): JsonResponse
    {
        $operation->load(['activeCrews', 'shiftModel', 'vehicleModel']);

        $shifts = Shift::active()->orderBy('name')->get()->map(fn ($s) => [
            'id' => $s->id,
            'name' => $s->name,
            'hours' => "{$s->start_time} - {$s->end_time}",
            'display' => "{$s->name} ({$s->start_time} - {$s->end_time})",
        ]);

        $vehicles = Vehicle::where('status', Vehicle::STATUS_ACTIVE)->orderBy('code')->get()->map(fn ($v) => [
            'id' => $v->id,
            'code' => $v->code,
            'plate' => $v->plate,
            'display' => "{$v->code} - {$v->plate}".($v->name ? " ({$v->name})" : ''),
        ]);

        $drivers = Personnel::active()
            ->whereHas('personnelType', fn ($q) => $q->where('name', PersonnelType::DRIVER_NAME))
            ->orderBy('first_name')
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'name' => "{$p->first_name} {$p->last_name}",
                'dni' => $p->dni,
                'role' => 'Conductor',
            ]);

        $assistants = Personnel::active()
            ->whereHas('personnelType', fn ($q) => $q->where('name', 'Ayudante'))
            ->orderBy('first_name')
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'name' => "{$p->first_name} {$p->last_name}",
                'dni' => $p->dni,
                'role' => 'Ayudante',
            ]);

        $currentCrews = $operation->activeCrews->map(fn ($c) => [
            'id' => $c->id,
            'role' => $c->role,
            'person_name' => $c->person_name,
            'dni' => $c->dni,
        ]);

        return response()->json([
            'operation' => [
                'id' => $operation->id,
                'code' => $operation->code,
                'date' => $operation->date?->format('d/m/Y'),
                'date_iso' => $operation->date?->format('Y-m-d'),
                'status' => $operation->status,
                'current_shift' => $operation->shift,
                'current_shift_id' => $operation->shift_id,
                'current_vehicle' => $operation->vehicle,
                'current_vehicle_id' => $operation->vehicle_id,
            ],
            'current_crews' => $currentCrews,
            'shifts' => $shifts,
            'vehicles' => $vehicles,
            'drivers' => $drivers,
            'assistants' => $assistants,
        ]);
    }

    /**
     * Aplica los cambios a la programación específica y cambia su estado a Reprogramado.
     */
    public function modifySchedule(Request $request, Operation $operation): JsonResponse
    {
        $validated = $request->validate([
            'changes' => ['required', 'array', 'min:1'],
            'changes.*.type' => ['required', 'string', 'in:Turno,Vehículo,Personal,Fecha'],
            'changes.*.old_value' => ['required', 'string'],
            'changes.*.new_id' => ['required'],
            'changes.*.new_value' => ['required', 'string'],
            'changes.*.reason' => ['required', 'string'],
            'changes.*.description' => ['nullable', 'string'],
        ], [
            'changes.required' => 'Debe registrar al menos un cambio.',
            'changes.*.reason.required' => 'Por cada cambio se debe especificar el motivo.',
        ]);

        DB::transaction(function () use ($operation, $validated) {
            foreach ($validated['changes'] as $change) {
                $type = $change['type'];
                $oldValue = $change['old_value'];
                $newId = $change['new_id'];
                $newValue = $change['new_value'];
                $reason = $change['reason'];
                $description = $change['description'] ?? null;

                $previousDate = $operation->date?->format('Y-m-d') ?? today()->format('Y-m-d');
                $newDate = $previousDate;

                if ($type === 'Fecha') {
                    $parsedDate = Carbon::parse($newId)->format('Y-m-d');
                    $newDate = $parsedDate;
                    $operation->update([
                        'date' => $parsedDate,
                    ]);
                } elseif ($type === 'Turno') {
                    $shift = Shift::find($newId);
                    if ($shift) {
                        $shiftText = "{$shift->name} ({$shift->start_time} - {$shift->end_time})";
                        $operation->update([
                            'shift' => $shiftText,
                            'shift_id' => $shift->id,
                            'scheduled_start_time' => substr($shift->start_time, 0, 5),
                            'scheduled_end_time' => substr($shift->end_time, 0, 5),
                        ]);
                    }
                } elseif ($type === 'Vehículo') {
                    $vehicle = Vehicle::find($newId);
                    if ($vehicle) {
                        $vehicleText = "{$vehicle->code} - {$vehicle->plate}".($vehicle->name ? " ({$vehicle->name})" : '');
                        $operation->update([
                            'vehicle' => $vehicleText,
                            'vehicle_id' => $vehicle->id,
                            'vehicle_status' => 'disponible',
                        ]);
                    }
                } elseif ($type === 'Personal') {
                    $newPersonnel = Personnel::find($newId);
                    if ($newPersonnel) {
                        // Buscar la asignación saliente
                        $crewMember = $operation->activeCrews()
                            ->where('person_name', 'like', "%{$oldValue}%")
                            ->first();

                        $role = $crewMember ? $crewMember->role : (
                            str_contains(strtolower($newPersonnel->personnelType?->name ?? ''), 'conductor') ? 'Conductor' : 'Ayudante'
                        );

                        if ($crewMember) {
                            $crewMember->update(['is_active' => false]);
                        }

                        OperationCrew::create([
                            'operation_id' => $operation->id,
                            'personnel_id' => $newPersonnel->id,
                            'person_name' => "{$newPersonnel->first_name} {$newPersonnel->last_name}",
                            'dni' => $newPersonnel->dni,
                            'role' => $role,
                            'attendance_status' => 'asistio',
                            'is_active' => true,
                        ]);
                    }
                }

                // Registrar en la bitácora de sustituciones / historial con la fecha anterior y nueva
                OperationSubstitution::create([
                    'operation_id' => $operation->id,
                    'type' => $type,
                    'previous_date' => $previousDate,
                    'new_date' => $newDate,
                    'outgoing_resource' => $oldValue,
                    'incoming_resource' => $newValue,
                    'reason' => $reason,
                    'description' => $description,
                    'authorized_by' => auth()->user()?->name ?? 'Supervisor de Operaciones',
                    'substituted_at' => now(),
                ]);
            }

            // La programación cambiará su estado a Reprogramado
            $operation->update([
                'status' => Operation::STATUS_RESCHEDULED,
            ]);

            $operation->refresh()->syncCrewAttendances();
        });

        return response()->json([
            'success' => true,
            'message' => 'La programación fue modificada y su estado cambió a Reprogramado exitosamente.',
            'status_label' => 'Reprogramado',
            'status' => Operation::STATUS_RESCHEDULED,
        ]);
    }
}