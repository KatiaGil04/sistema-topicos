<?php

/*
 * Programaciones (versión de Katia), adaptada al esquema unificado de grupos de personal
 * (shift_id/zone_id/vehicle_id, assistant1_id/assistant2_id, work_days, status).
 * Los grupos se leen mediante PersonnelGroup::toScheduleTemplate().
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use App\Models\Operation;
use App\Models\Personnel;
use App\Models\PersonnelGroup;
use App\Models\PersonnelType;
use App\Models\Shift;
use App\Models\Vehicle;
use App\Models\Zone;
use App\ScheduleAvailability;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'zone' => ['nullable', 'string', 'max:100'],
            'shift' => ['nullable', 'string', 'max:50'],
        ]);

        $query = Operation::with(['personnelGroup', 'schedule.group', 'activeCrews', 'driver', 'assistantOne', 'assistantTwo'])
            ->where(fn ($operations) => $operations->whereNotNull('personnel_group_id')->orWhereNotNull('schedule_id'))
            ->orderByDesc('date')->orderByDesc('id');

        if (isset($filters['start_date'])) {
            $query->whereDate('date', '>=', $filters['start_date']);
        }
        if (isset($filters['end_date'])) {
            $query->whereDate('date', '<=', $filters['end_date']);
        }
        if (isset($filters['zone'])) {
            $query->where('zone', $filters['zone']);
        }
        if (isset($filters['shift'])) {
            $query->where('shift', $filters['shift']);
        }

        $allPersonnel = Personnel::active()->orderBy('first_name')->get();

        return view('admin.schedules.index', [
            'operations' => $query->get(),
            // Grupos de personal (esquema unificado) convertidos a la plantilla que usa esta página.
            'groups' => PersonnelGroup::active()
                ->with(['zone', 'shift', 'vehicle'])
                ->whereHas('zone', fn ($zones) => $zones->active())
                ->whereHas('shift', fn ($shifts) => $shifts->active())
                ->whereHas('vehicle', fn ($vehicles) => $vehicles->active())
                ->whereHas('driver', fn ($people) => $people->active()->whereHas('personnelType', fn ($types) => $types->active()->where('name', PersonnelType::DRIVER_NAME)))
                ->whereHas('assistant1', fn ($people) => $people->active())
                ->orderBy('name')->get()
                ->map(fn (PersonnelGroup $group) => $group->toScheduleTemplate()),
            'people' => Personnel::active()->whereHas('personnelType', fn ($types) => $types->active()->where('name', '!=', PersonnelType::DRIVER_NAME))->orderBy('first_name')->get(),
            'drivers' => Personnel::active()->whereHas('personnelType', fn ($types) => $types->active()->where('name', PersonnelType::DRIVER_NAME))->orderBy('first_name')->get(),
            'allPersonnel' => $allPersonnel,
            'zones' => Zone::active()->orderBy('name')->pluck('name')->merge(Operation::distinct()->whereNotNull('zone')->pluck('zone'))->unique()->filter()->values(),
            'shifts' => Shift::active()->orderBy('name')->get(),
            'availableZones' => Zone::active()->orderBy('name')->get(['name']),
            'availableShifts' => Shift::active()->orderBy('name')->get(['name', 'start_time', 'end_time']),
            'availableVehicles' => Vehicle::active()->orderBy('name')->get(['code', 'name', 'occupant_capacity']),
            'predefinedReasons' => [
                'shift' => ['Imprevistos', 'Falla técnica', 'Condiciones climáticas', 'Reasignación operativa', 'Ajuste de ruta', 'Otro'],
                'vehicle' => ['Falla mecánica', 'Mantenimiento preventivo', 'Capacidad insuficiente', 'Imprevistos', 'Otro'],
                'personnel' => ['Descanso médico', 'Permiso particular', 'Falta injustificada', 'Imprevistos', 'Capacitación', 'Otro'],
            ],
        ]);
    }

    public function validateAvailability(Request $request, ScheduleAvailability $availability, ?Operation $operation = null): JsonResponse
    {
        if ($operation && ! in_array($operation->status, [Operation::STATUS_SCHEDULED, Operation::STATUS_RESCHEDULED], true)) {
            return response()->json(['errors' => ['Este recorrido ya fue iniciado, finalizado o cancelado.']], 422);
        }

        $payload = $this->payload($request, $operation);
        $excludeHolidays = filter_var($request->input('exclude_holidays', true), FILTER_VALIDATE_BOOLEAN);
        $excludedHolidaysInput = $request->input('excluded_holidays');
        $excludedHolidayDates = is_array($excludedHolidaysInput) ? array_values(array_filter($excludedHolidaysInput)) : null;

        $result = $availability->check(
            $payload['start_date'],
            $payload['end_date'],
            $payload['items'],
            excludingOperationId: $operation?->id,
            excludeHolidays: $excludeHolidays,
            excludedHolidayDates: $excludedHolidayDates
        );

        if ($result['errors'] !== []) {
            $request->session()->forget('schedule_validation');

            return response()->json([
                'errors' => $result['errors'],
                'warnings' => $result['warnings'],
                'group_feedback' => $result['group_feedback'],
                'uncovered_days' => $result['uncovered_days'],
                'holidays' => $result['holidays'],
                'skipped_holidays' => $result['skipped_holidays'],
            ], 422);
        }

        $token = bin2hex(random_bytes(20));
        $request->session()->put('schedule_validation', [
            'token' => $token,
            'fingerprint' => $this->fingerprint($payload, $operation),
        ]);

        return response()->json([
            'message' => 'Todo está correcto. Puede guardar la programación.',
            'token' => $token,
            'days' => collect($result['dates'])->sum(fn (array $days): int => count($days)),
            'skipped_holidays' => $result['skipped_holidays'],
            'holidays' => $result['holidays'],
            'warnings' => $result['warnings'],
            'group_feedback' => $result['group_feedback'],
            'uncovered_days' => $result['uncovered_days'],
        ]);
    }

    public function validateField(Request $request, Operation $operation, ScheduleAvailability $availability): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['shift', 'vehicle', 'personnel'])],
            'value' => ['required', 'string'],
        ]);

        $res = $availability->checkField($operation, $data['type'], $data['value']);

        return response()->json($res);
    }

    public function store(Request $request, ScheduleAvailability $availability): RedirectResponse
    {
        return $this->save($request, $availability);
    }

    public function storeBulk(Request $request, ScheduleAvailability $availability): RedirectResponse
    {
        return $this->save($request, $availability, bulk: true);
    }

    public function update(Request $request, Operation $operation, ScheduleAvailability $availability): RedirectResponse
    {
        $this->ensureScheduledOperation($operation);
        if (! in_array($operation->status, [Operation::STATUS_SCHEDULED, Operation::STATUS_RESCHEDULED], true)) {
            return back()->with('error', 'Solo se puede modificar un recorrido que aún no se inició.');
        }

        return $this->save($request, $availability, operation: $operation);
    }

    /**
     * Reprograma una operación aplicando cambios específicos de turno, vehículo o personal con motivos.
     */
    public function reschedule(Request $request, Operation $operation, ScheduleAvailability $availability): JsonResponse|RedirectResponse
    {
        $this->ensureScheduledOperation($operation);
        if (! in_array($operation->status, [Operation::STATUS_SCHEDULED, Operation::STATUS_RESCHEDULED], true)) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Solo se puede modificar un recorrido que aún no se inició.'], 422);
            }

            return back()->with('error', 'Solo se puede modificar un recorrido que aún no se inició.');
        }

        $validated = $request->validate([
            'changes' => ['required', 'array', 'min:1'],
            'changes.*.type' => ['required', Rule::in(['shift', 'vehicle', 'personnel'])],
            'changes.*.field' => ['required', 'string'],
            'changes.*.old_value' => ['required', 'string'],
            'changes.*.new_value' => ['required', 'string'],
            'changes.*.reason' => ['required', 'string', 'max:255'],
            'changes.*.description' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($operation, $validated, $availability): void {
            $operation->lockForUpdate();

            foreach ($validated['changes'] as $change) {
                $type = $change['type'];
                $field = $change['field'];
                $newValue = $change['new_value'];
                $oldValue = $change['old_value'];
                $reason = $change['reason'];
                $description = $change['description'] ?: $reason;

                if ($type === 'shift') {
                    $shift = Shift::where('name', $newValue)->firstOrFail();
                    $check = $availability->checkField($operation, 'shift', $shift->name);
                    if (! $check['available']) {
                        throw ValidationException::withMessages(['shift' => $check['message']]);
                    }
                    $operation->update(['shift' => $shift->name, 'shift_id' => $shift->id]);
                } elseif ($type === 'vehicle') {
                    $vehicle = Vehicle::where('code', $newValue)->firstOrFail();
                    $check = $availability->checkField($operation, 'vehicle', $vehicle->code);
                    if (! $check['available']) {
                        throw ValidationException::withMessages(['vehicle' => $check['message']]);
                    }
                    $operation->update(['vehicle' => $vehicle->code, 'vehicle_id' => $vehicle->id]);
                } elseif ($type === 'personnel') {
                    $person = Personnel::with('personnelType')->findOrFail($newValue);
                    $check = $availability->checkField($operation, 'personnel', $person->id);
                    if (! $check['available']) {
                        throw ValidationException::withMessages(['personnel' => $check['message']]);
                    }

                    if ($field === 'driver_id') {
                        $operation->update(['driver_id' => $person->id]);
                        $crew = $operation->crews()->where('role', 'Conductor')->first();
                        if ($crew) {
                            $crew->update([
                                'person_name' => trim($person->first_name.' '.$person->last_name),
                                'dni' => $person->dni,
                            ]);
                        } else {
                            $operation->crews()->create([
                                'person_name' => trim($person->first_name.' '.$person->last_name),
                                'dni' => $person->dni,
                                'role' => 'Conductor',
                                'attendance_status' => 'pendiente',
                                'is_active' => true,
                            ]);
                        }
                    } elseif ($field === 'assistant_one_id') {
                        $operation->update(['assistant_one_id' => $person->id]);
                        $crew = $operation->crews()->where('role', 'Ayudante 1')->first();
                        if ($crew) {
                            $crew->update([
                                'person_name' => trim($person->first_name.' '.$person->last_name),
                                'dni' => $person->dni,
                            ]);
                        } else {
                            $operation->crews()->create([
                                'person_name' => trim($person->first_name.' '.$person->last_name),
                                'dni' => $person->dni,
                                'role' => 'Ayudante 1',
                                'attendance_status' => 'pendiente',
                                'is_active' => true,
                            ]);
                        }
                    } elseif ($field === 'assistant_two_id') {
                        $operation->update(['assistant_two_id' => $person->id]);
                        $crew = $operation->crews()->where('role', 'Ayudante 2')->first();
                        if ($crew) {
                            $crew->update([
                                'person_name' => trim($person->first_name.' '.$person->last_name),
                                'dni' => $person->dni,
                            ]);
                        } else {
                            $operation->crews()->create([
                                'person_name' => trim($person->first_name.' '.$person->last_name),
                                'dni' => $person->dni,
                                'role' => 'Ayudante 2',
                                'attendance_status' => 'pendiente',
                                'is_active' => true,
                            ]);
                        }
                    }
                }

                // Guardar en bitácora de cambios con el nombre legible del personal si aplica
                $beforeFormatted = $oldValue;
                $afterFormatted = $newValue;
                if ($type === 'personnel' && isset($person)) {
                    $afterFormatted = trim($person->first_name.' '.$person->last_name);
                }

                $operation->scheduleChanges()->create([
                    'schedule_id' => $operation->schedule_id,
                    'user_id' => auth()->id(),
                    'action' => 'reprogramada',
                    'details' => [
                        'type' => $type,
                        'before' => $beforeFormatted,
                        'after' => $afterFormatted,
                        'reason' => $reason,
                        'description' => $description,
                    ],
                ]);
            }

            // Cambiar estado a REPROGRAMADA
            $operation->update(['status' => Operation::STATUS_RESCHEDULED]);
        });

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Programación modificada con éxito. El estado se actualizó a Reprogramado.',
            ]);
        }

        return to_route('admin.schedules.index')->with('success', 'Programación modificada con éxito.');
    }

    /**
     * Muestra información detallada del grupo y su historial de cambios para el modal.
     */
    public function details(Operation $operation): JsonResponse
    {
        $this->ensureScheduledOperation($operation);
        $operation->load(['personnelGroup', 'activeCrews', 'scheduleChanges.user', 'schedule.changes.user']);

        $crews = $operation->activeCrews->map(fn ($crew) => [
            'role' => $crew->role,
            'name' => $crew->person_name,
            'dni' => $crew->dni,
        ]);

        $rawChanges = $operation->scheduleChanges->concat($operation->schedule?->changes ?? collect())
            ->sortByDesc('created_at');

        // Caché de nombres de personal para resolver IDs pasados en bitácoras
        $personnelMap = Personnel::all()->mapWithKeys(fn ($p) => [$p->id => trim($p->first_name.' '.$p->last_name)]);

        $changes = $rawChanges->map(function ($change) use ($personnelMap) {
            $details = is_array($change->details) ? $change->details : [];
            $action = $change->action;
            $type = $details['type'] ?? $action;
            $typeLabel = match ($type) {
                'shift' => 'Turno',
                'vehicle' => 'Vehículo',
                'personnel' => 'Personal',
                'creada' => 'Creación',
                'modificada' => 'Modificación',
                'finalizada' => 'Finalización',
                default => ucfirst($type),
            };

            $before = $details['before'] ?? '—';
            $after = $details['after'] ?? '—';

            // Formatear arrays (como en la creación inicial del recorrido) de forma legible
            $formatValue = function ($val) use ($type, $personnelMap) {
                if (is_null($val) || $val === '—') {
                    return '—';
                }

                if (is_array($val)) {
                    $parts = [];
                    if (! empty($val['route_name'])) {
                        $parts[] = 'Grupo: '.$val['route_name'];
                    }
                    if (! empty($val['shift'])) {
                        $parts[] = 'Turno: '.$val['shift'];
                    }
                    if (! empty($val['vehicle'])) {
                        $parts[] = 'Vehículo: '.$val['vehicle'];
                    }
                    if (! empty($val['zone'])) {
                        $parts[] = 'Zona: '.$val['zone'];
                    }
                    if (! empty($val['driver_id']) && isset($personnelMap[$val['driver_id']])) {
                        $parts[] = 'Conductor: '.$personnelMap[$val['driver_id']];
                    }
                    if (! empty($val['assistant_one_id']) && isset($personnelMap[$val['assistant_one_id']])) {
                        $parts[] = 'Ayudante 1: '.$personnelMap[$val['assistant_one_id']];
                    }
                    if (! empty($val['assistant_two_id']) && isset($personnelMap[$val['assistant_two_id']])) {
                        $parts[] = 'Ayudante 2: '.$personnelMap[$val['assistant_two_id']];
                    }

                    if (! empty($parts)) {
                        return implode(' • ', $parts);
                    }

                    // Fallback para otros arrays
                    $clean = [];
                    foreach ($val as $k => $v) {
                        if ($v !== null && $v !== '') {
                            $clean[] = ucfirst(str_replace('_', ' ', $k)).': '.$v;
                        }
                    }

                    return ! empty($clean) ? implode(' • ', $clean) : '—';
                }

                // Si es un ID numérico de personal en un cambio de tipo personal
                if ($type === 'personnel' && is_numeric($val) && isset($personnelMap[(int) $val])) {
                    return $personnelMap[(int) $val];
                }

                return (string) $val;
            };

            $beforeFormatted = $formatValue($before);
            $afterFormatted = $formatValue($after);

            $reason = $details['reason'] ?? ($details['description'] ?? '—');
            if (isset($details['description']) && $details['description'] !== $reason) {
                $reason .= ': '.$details['description'];
            }

            if ($action === 'creada' && $reason === '—') {
                $reason = 'Programación inicial del recorrido';
            }

            return [
                'date' => $change->created_at->format('d/m/Y H:i'),
                'type' => $typeLabel,
                'raw_type' => $type,
                'before' => $beforeFormatted,
                'after' => $afterFormatted,
                'reason' => $reason,
                'user' => $change->user?->name ?? 'Sistema',
            ];
        })->values();

        return response()->json([
            'operation' => [
                'id' => $operation->id,
                'code' => $operation->code,
                'group_name' => $operation->personnelGroup?->name ?? $operation->schedule?->group?->name ?? 'Grupo de Trabajo',
                'date' => $operation->date->format('d/m/Y'),
                'zone' => $operation->zone,
                'shift' => $operation->shift,
                'vehicle' => $operation->vehicle,
                'status' => $operation->status,
            ],
            'crews' => $crews,
            'changes' => $changes,
        ]);
    }

    public function holidaysInRange(Request $request): JsonResponse
    {
        $start = $request->query('start_date');
        $end = $request->query('end_date');

        if (! $start || ! $end) {
            return response()->json(['holidays' => []]);
        }

        $holidays = Holiday::where('is_active', true)
            ->whereBetween('date', [$start, $end])
            ->orderBy('date')
            ->get(['date', 'description'])
            ->map(fn ($h) => [
                'date' => $h->date->toDateString(),
                'formatted_date' => $h->date->format('d/m/Y'),
                'description' => $h->description,
            ]);

        return response()->json(['holidays' => $holidays]);
    }

    public function destroy(Operation $operation): RedirectResponse
    {
        $this->ensureScheduledOperation($operation);
        if (! in_array($operation->status, [Operation::STATUS_SCHEDULED, Operation::STATUS_RESCHEDULED], true)) {
            return back()->with('error', 'Solo se puede eliminar un recorrido sin iniciar.');
        }

        DB::transaction(function () use ($operation): void {
            $operation->crews()->delete();
            $operation->scheduleChanges()->delete();
            $operation->delete();
        });

        return to_route('admin.schedules.index')->with('success', 'Recorrido programado eliminado.');
    }

    public function finish(Operation $operation): RedirectResponse
    {
        $this->ensureScheduledOperation($operation);
        if (! in_array($operation->status, [Operation::STATUS_SCHEDULED, Operation::STATUS_RESCHEDULED], true)) {
            return back()->with('error', 'Este recorrido ya se inició o cerró.');
        }

        DB::transaction(function () use ($operation): void {
            $operation->update(['status' => Operation::STATUS_FINISHED]);
            $operation->scheduleChanges()->create([
                'user_id' => auth()->id(),
                'action' => 'finalizada',
                'details' => ['status' => Operation::STATUS_FINISHED],
            ]);
        });

        return to_route('admin.schedules.index')->with('success', 'Programación finalizada.');
    }

    public function history(Operation $operation): View
    {
        $this->ensureScheduledOperation($operation);
        $operation->load(['scheduleChanges', 'schedule.changes']);

        return view('admin.schedules.history', [
            'operation' => $operation,
            'changes' => $operation->scheduleChanges->concat($operation->schedule?->changes ?? collect())
                ->sortByDesc('created_at'),
        ]);
    }

    private function save(Request $request, ScheduleAvailability $availability, bool $bulk = false, ?Operation $operation = null): RedirectResponse
    {
        $payload = $this->payload($request, $operation);
        if (($payload['mode'] === 'mass') !== $bulk) {
            throw ValidationException::withMessages(['mode' => 'Tipo de programación incorrecto.']);
        }

        $validation = $request->session()->get('schedule_validation');
        if (! $validation || ! hash_equals($validation['token'], (string) $request->input('validation_token'))
            || ! hash_equals($validation['fingerprint'], $this->fingerprint($payload, $operation))) {
            throw ValidationException::withMessages(['availability' => 'Valide la disponibilidad después de cada cambio antes de guardar.']);
        }

        $excludeHolidays = filter_var($request->input('exclude_holidays', true), FILTER_VALIDATE_BOOLEAN);
        $excludedHolidaysInput = $request->input('excluded_holidays');
        $excludedHolidayDates = is_array($excludedHolidaysInput) ? array_values(array_filter($excludedHolidaysInput)) : null;

        DB::transaction(function () use ($availability, $payload, $operation, $excludeHolidays, $excludedHolidayDates): void {
            PersonnelGroup::whereIn('id', array_column($payload['items'], 'group_id'))->orderBy('id')->lockForUpdate()->get();
            $personIds = collect($payload['items'])->flatMap(fn (array $item): array => array_filter([
                $item['driver_id'], $item['assistant_one_id'], $item['assistant_two_id'],
            ]))->unique()->all();
            $people = Personnel::whereIn('id', $personIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            Zone::whereIn('name', array_column($payload['items'], 'zone'))->orderBy('id')->lockForUpdate()->get();
            Vehicle::whereIn('code', array_column($payload['items'], 'vehicle'))->orderBy('id')->lockForUpdate()->get();
            if ($operation) {
                Operation::whereKey($operation->id)->lockForUpdate()->firstOrFail();
            }

            $result = $availability->check(
                $payload['start_date'],
                $payload['end_date'],
                $payload['items'],
                excludingOperationId: $operation?->id,
                excludeHolidays: $excludeHolidays,
                excludedHolidayDates: $excludedHolidayDates
            );

            if ($result['errors'] !== []) {
                throw ValidationException::withMessages(['availability' => implode(' ', $result['errors'])]);
            }

            $shiftIds = Shift::whereIn('name', array_column($payload['items'], 'shift'))->pluck('id', 'name');
            $zoneIds = Zone::whereIn('name', array_column($payload['items'], 'zone'))->pluck('id', 'name');
            $vehicleIds = Vehicle::whereIn('code', array_column($payload['items'], 'vehicle'))->pluck('id', 'code');

            foreach ($payload['items'] as $item) {
                foreach ($result['dates'][$item['group_id']] as $date) {
                    $values = [
                        'personnel_group_id' => $item['group_id'],
                        'date' => $date,
                        'shift' => $item['shift'],
                        'zone' => $item['zone'],
                        'route_name' => $item['route_name'],
                        'vehicle' => $item['vehicle'],
                        'driver_id' => $item['driver_id'],
                        'assistant_one_id' => $item['assistant_one_id'],
                        'assistant_two_id' => $item['assistant_two_id'],
                        'notes' => $payload['notes'],
                        'shift_id' => $shiftIds[$item['shift']] ?? null,
                        'zone_id' => $zoneIds[$item['zone']] ?? null,
                        'vehicle_id' => $vehicleIds[$item['vehicle']] ?? null,
                    ];
                    $before = $operation?->only(array_keys($values));
                    if ($operation) {
                        $operation->crews()->delete();
                        $operation->update($values);
                        $dailyOperation = $operation;
                    } else {
                        $dailyOperation = Operation::create($values + ['status' => Operation::STATUS_SCHEDULED]);
                    }

                    foreach (['driver_id' => 'Conductor', 'assistant_one_id' => 'Ayudante 1', 'assistant_two_id' => 'Ayudante 2'] as $field => $role) {
                        if ($item[$field]) {
                            $person = $people[$item[$field]];
                            $dailyOperation->crews()->create([
                                'person_name' => trim($person->first_name.' '.$person->last_name),
                                'dni' => $person->dni,
                                'role' => $role,
                                'attendance_status' => 'pendiente',
                                'is_active' => true,
                            ]);
                        }
                    }

                    $dailyOperation->scheduleChanges()->create([
                        'user_id' => auth()->id(),
                        'action' => $operation ? 'modificada' : 'creada',
                        'details' => ['before' => $before, 'after' => $values],
                    ]);
                }
            }
        });

        $request->session()->forget('schedule_validation');

        return to_route('admin.schedules.index')->with('success', 'Recorridos diarios generados correctamente.');
    }

    /** @return array{mode: string, start_date: string, end_date: string, notes: ?string, items: list<array<string, mixed>>} */
    private function payload(Request $request, ?Operation $operation = null): array
    {
        $data = $request->validate([
            'mode' => ['required', Rule::in(['single', 'mass'])],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'group_id' => ['required_if:mode,single', 'nullable', 'integer', Rule::exists('personnel_groups', 'id')->where('status', PersonnelGroup::STATUS_ACTIVE)],
            'group_ids' => ['required_if:mode,mass', 'nullable', 'array', 'min:1'],
            'group_ids.*' => ['integer', 'distinct', Rule::exists('personnel_groups', 'id')->where('status', PersonnelGroup::STATUS_ACTIVE)],
            'group_data' => ['nullable', 'array'],
            'driver_id' => ['required_if:mode,single', 'nullable', 'integer', Rule::exists('personnels', 'id')->where('status', Personnel::STATUS_ACTIVE)],
            'assistant_one_id' => ['required_if:mode,single', 'nullable', 'integer', Rule::exists('personnels', 'id')->where('status', Personnel::STATUS_ACTIVE), 'different:driver_id'],
            'assistant_two_id' => ['nullable', 'integer', Rule::exists('personnels', 'id')->where('status', Personnel::STATUS_ACTIVE), 'different:driver_id', 'different:assistant_one_id'],
            'zone' => ['nullable', 'string', 'max:100', Rule::exists('zones', 'name')->where('status', Zone::STATUS_ACTIVE)],
            'shift' => ['nullable', 'string', 'max:50', Rule::exists('shifts', 'name')->where('status', Shift::STATUS_ACTIVE)],
            'vehicle' => ['nullable', 'string', 'max:100', Rule::exists('vehicles', 'code')->where('status', Vehicle::STATUS_ACTIVE)],
            'route_name' => ['nullable', 'string', 'max:150'],
            'weekdays' => ['required_if:mode,single', 'nullable', 'array', 'min:1'],
            'weekdays.*' => ['integer', 'between:0,6', 'distinct'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'group_id.required_if' => 'Seleccione un grupo activo.',
            'group_id.exists' => 'Seleccione un grupo activo.',
            'group_ids.required_if' => 'Seleccione al menos un grupo de trabajo.',
            'group_ids.min' => 'Seleccione al menos un grupo de trabajo.',
            'group_ids.*.exists' => 'Todos los grupos seleccionados deben estar activos.',
            'zone.exists' => 'Seleccione una zona activa.',
            'shift.exists' => 'Seleccione un turno activo.',
            'vehicle.exists' => 'Seleccione un vehículo activo.',
            'driver_id.required_if' => 'Seleccione un conductor.',
            'driver_id.exists' => 'Seleccione un conductor activo.',
            'assistant_one_id.required_if' => 'Seleccione el ayudante 1.',
            'assistant_one_id.exists' => 'Seleccione un ayudante 1 activo.',
            'assistant_two_id.exists' => 'Seleccione un ayudante 2 activo.',
            'assistant_one_id.different' => 'El ayudante 1 debe ser diferente del conductor.',
            'assistant_two_id.different' => 'El ayudante 2 debe ser diferente del conductor y del ayudante 1.',
            'end_date.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
        ]);

        if (Carbon::parse($data['start_date'])->diffInDays(Carbon::parse($data['end_date'])) > 366) {
            throw ValidationException::withMessages(['end_date' => 'El rango no puede superar 366 días.']);
        }
        if ($operation && ($data['mode'] !== 'single' || $data['start_date'] !== $data['end_date'])) {
            throw ValidationException::withMessages(['end_date' => 'La edición de un recorrido debe corresponder a una sola fecha.']);
        }

        $groupIds = $data['mode'] === 'mass' ? $data['group_ids'] : [$data['group_id']];
        $groups = PersonnelGroup::with(['zone', 'shift', 'vehicle'])->whereIn('id', $groupIds)->get()
            ->map(fn (PersonnelGroup $group) => $group->toScheduleTemplate())
            ->keyBy('id');
        $groupData = $request->input('group_data', []);

        $items = [];
        foreach ($groupIds as $groupId) {
            $group = $groups[(int) $groupId];
            $weekdays = $data['mode'] === 'mass' ? $group->weekdays : $data['weekdays'];
            $weekdays = array_map('intval', $weekdays);
            sort($weekdays);

            // Permitir que en modo masivo el usuario cambie conductor o ayudantes por grupo
            $customGroup = $groupData[$groupId] ?? [];

            $driverId = $data['mode'] === 'mass'
                ? (! empty($customGroup['driver_id']) ? (int) $customGroup['driver_id'] : $group->driver_id)
                : (int) $data['driver_id'];

            $assistantOneId = $data['mode'] === 'mass'
                ? (! empty($customGroup['assistant_one_id']) ? (int) $customGroup['assistant_one_id'] : $group->assistant_one_id)
                : (int) $data['assistant_one_id'];

            $assistantTwoId = $data['mode'] === 'mass'
                ? (array_key_exists('assistant_two_id', $customGroup) ? (! empty($customGroup['assistant_two_id']) ? (int) $customGroup['assistant_two_id'] : null) : $group->assistant_two_id)
                : (array_key_exists('assistant_two_id', $data) ? $data['assistant_two_id'] : $group->assistant_two_id);

            $items[] = [
                'group_id' => (int) $groupId,
                'driver_id' => $driverId,
                'assistant_one_id' => $assistantOneId,
                'assistant_two_id' => $assistantTwoId ? (int) $assistantTwoId : null,
                'weekdays' => $weekdays,
                'zone' => $data['mode'] === 'mass' ? $group->zone : ($data['zone'] ?? $group->zone),
                'shift' => $data['mode'] === 'mass' ? $group->shift : ($data['shift'] ?? $group->shift),
                'vehicle' => $data['mode'] === 'mass' ? $group->vehicle : ($data['vehicle'] ?? $group->vehicle),
                'route_name' => $data['mode'] === 'mass' ? $group->route_name : ($data['route_name'] ?? $group->route_name),
            ];
        }
        usort($items, fn (array $a, array $b): int => $a['group_id'] <=> $b['group_id']);

        return [
            'mode' => $data['mode'],
            'start_date' => Carbon::parse($data['start_date'])->toDateString(),
            'end_date' => Carbon::parse($data['end_date'])->toDateString(),
            'notes' => $data['notes'] ?? null,
            'items' => $items,
        ];
    }

    private function fingerprint(array $payload, ?Operation $operation): string
    {
        return hash('sha256', json_encode([$payload, $operation?->id, auth()->id()]));
    }

    private function ensureScheduledOperation(Operation $operation): void
    {
        abort_unless($operation->personnel_group_id || $operation->schedule_id, 404);
    }
}
