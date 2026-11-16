<?php

namespace App;

use App\Models\Holiday;
use App\Models\Operation;
use App\Models\Personnel;
use App\Models\PersonnelGroup;
use App\Models\PersonnelType;
use App\Models\Shift;
use App\Models\Vehicle;
use App\Models\Zone;
use Illuminate\Support\Carbon;

class ScheduleAvailability
{
    /**
     * @param  list<array{group_id: int, driver_id: int, assistant_one_id: int, assistant_two_id: ?int, weekdays: list<int>, zone?: string, shift?: string, vehicle?: string}>  $items
     * @param  list<string>|null  $excludedHolidayDates
     * @return array{errors: list<string>, warnings: list<string>, group_feedback: array<int, array<string, array{status: string, message: string}>>, uncovered_days: list<string>, dates: array<int, list<string>>, skipped_holidays: list<string>, holidays: list<array{date: string, formatted_date: string, description: string}>}
     */
    public function check(string $startDate, string $endDate, array $items, ?int $excludingScheduleId = null, ?int $excludingOperationId = null, bool $excludeHolidays = true, ?array $excludedHolidayDates = null): array
    {
        $errors = [];
        $warnings = [];
        $uncoveredDays = [];
        $groupFeedback = [];
        $dates = [];
        $skippedHolidays = [];

        // Los grupos se convierten a la plantilla que usa este servicio (zona/turno/vehículo
        // por nombre, días como números, assistant_one/two), ver PersonnelGroup::toScheduleTemplate().
        $groups = PersonnelGroup::with(['zone', 'shift', 'vehicle'])
            ->whereIn('id', array_column($items, 'group_id'))
            ->get()
            ->map(fn (PersonnelGroup $group) => $group->toScheduleTemplate())
            ->keyBy('id');
        $personIds = collect($items)->flatMap(fn (array $item) => array_filter([$item['driver_id'], $item['assistant_one_id'], $item['assistant_two_id']]))->unique()->all();
        $people = Personnel::with(['contracts', 'vacations', 'personnelType'])->whereIn('id', $personIds)->get()->keyBy('id');
        $vehicles = Vehicle::active()->whereIn('code', array_map(fn (array $item): string => $item['vehicle'] ?? $groups->get($item['group_id'])?->vehicle ?? '', $items))
            ->get()->keyBy('code');
        $zones = Zone::active()->whereIn('name', array_map(fn (array $item): string => $item['zone'] ?? $groups->get($item['group_id'])?->zone ?? '', $items))
            ->get()->keyBy('name');
        $shifts = Shift::active()->whereIn('name', array_map(fn (array $item): string => $item['shift'] ?? $groups->get($item['group_id'])?->shift ?? '', $items))
            ->get()->keyBy('name');

        $holidayRecords = Holiday::where('is_active', true)
            ->whereBetween('date', [$startDate, $endDate])
            ->orderBy('date')
            ->get();
        $holidays = $holidayRecords->mapWithKeys(fn (Holiday $h) => [$h->date->toDateString() => $h->description]);
        $holidayList = $holidayRecords->map(fn (Holiday $h) => [
            'date' => $h->date->toDateString(),
            'formatted_date' => $h->date->format('d/m/Y'),
            'description' => $h->description,
        ])->all();

        $existing = Operation::with(['schedule', 'crews'])
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->where('status', '!=', Operation::STATUS_CANCELLED)
            ->when($excludingScheduleId, fn ($query) => $query->where(fn ($same) => $same->where('schedule_id', '!=', $excludingScheduleId)->orWhereNull('schedule_id')))
            ->when($excludingOperationId, fn ($query) => $query->whereKeyNot($excludingOperationId))
            ->get()->groupBy(fn (Operation $operation) => $operation->date->toDateString());

        $planned = [];

        foreach ($items as $item) {
            $groupId = $item['group_id'];
            $group = $groups->get($groupId);
            if (! $group || ! $group->is_active) {
                $errors[] = 'El grupo seleccionado no está disponible.';

                continue;
            }

            $groupFeedback[$groupId] = [
                'driver' => ['status' => 'ok', 'message' => '● Conductor disponible'],
                'assistant_one' => ['status' => 'ok', 'message' => '● Ayudante 1 disponible'],
                'assistant_two' => ['status' => 'ok', 'message' => $item['assistant_two_id'] ? '● Ayudante 2 disponible' : '—'],
            ];

            $zone = $item['zone'] ?? $group->zone;
            $shift = $item['shift'] ?? $group->shift;
            $vehicle = $item['vehicle'] ?? $group->vehicle;

            if (! $zones->get($zone)?->isActive()) {
                $errors[] = "{$group->name}: la zona {$zone} no está registrada o está inactiva.";
            }
            if (! $shifts->get($shift)?->isActive()) {
                $errors[] = "{$group->name}: el turno {$shift} no está registrado o está inactivo.";
            }

            $ids = array_values(array_filter([$item['driver_id'], $item['assistant_one_id'], $item['assistant_two_id']]));
            $selectedVehicle = $vehicles->get($vehicle);
            if (! $selectedVehicle || ! $selectedVehicle->isActive()) {
                $errors[] = "{$group->name}: el vehículo {$vehicle} no está registrado o está inactivo.";
            } elseif ($selectedVehicle->occupant_capacity < count($ids)) {
                $errors[] = "{$group->name}: el vehículo {$vehicle} no tiene capacidad para toda la tripulación.";
            }

            if (count($ids) !== count(array_unique($ids))) {
                $errors[] = "{$group->name}: el conductor y los ayudantes deben ser personas diferentes.";
                $errors[] = "Duplicado en tripulación de {$group->name}.";
            }

            $driverPerson = $people->get($item['driver_id']);
            if ($driverPerson?->personnelType?->name !== PersonnelType::DRIVER_NAME
                || ! $driverPerson?->personnelType?->isActive()) {
                $errors[] = "{$group->name}: el conductor seleccionado no tiene el tipo Conductor.";
            }

            foreach (['assistant_one_id' => 'ayudante 1', 'assistant_two_id' => 'ayudante 2'] as $field => $label) {
                if (! $item[$field]) {
                    continue;
                }
                $type = $people->get($item[$field])?->personnelType;
                if (! $type?->isActive() || $type->name === PersonnelType::DRIVER_NAME) {
                    $errors[] = "{$group->name}: el {$label} debe estar activo y no ser conductor.";
                }
            }

            // Días no cubiertos
            $groupWeekdays = $item['weekdays'] ?? $group->weekdays;
            $uncoveredDays[] = "El grupo {$group->name} solo cubre días {$this->formatWeekdays($groupWeekdays)}";

            $dates[$group->id] = [];
            $conflictsByPerson = [];
            $existingDates = [];

            for ($day = Carbon::parse($startDate); $day->lte(Carbon::parse($endDate)); $day->addDay()) {
                if (! in_array($day->dayOfWeek, $groupWeekdays, true)) {
                    continue;
                }

                $date = $day->toDateString();
                if ($holidays->has($date)) {
                    $shouldExcludeThisHoliday = $excludedHolidayDates !== null
                        ? in_array($date, $excludedHolidayDates, true)
                        : $excludeHolidays;

                    if ($shouldExcludeThisHoliday) {
                        $skippedHolidays[] = $date;

                        continue;
                    }
                    $errors[] = "{$date}: No se puede programar en el feriado '{$holidays->get($date)}'.";
                }

                $dates[$group->id][] = $date;

                // Verificar existencia previa
                if ($existing->has($date)) {
                    $existingDates[] = $date;
                }

                foreach ($ids as $id) {
                    $person = $people->get($id);
                    if (! $person || ! $person->isActive()) {
                        $conflictsByPerson[$id][] = $date;
                        $errors[] = "{$date}: personal #{$id} inactivo o inexistente.";

                        continue;
                    }

                    $name = trim($person->first_name.' '.$person->last_name);
                    $hasContract = $person->contracts->contains(fn ($contract) => $contract->isActive()
                        && $contract->start_date->toDateString() <= $date
                        && (! $contract->end_date || $contract->end_date->toDateString() >= $date));
                    if (! $hasContract) {
                        $conflictsByPerson[$id][] = $date;
                        $errors[] = "{$date}: {$name} no tiene contrato vigente.";
                    }
                    if ($person->vacations->contains(fn ($vacation) => $vacation->status === 1
                        && $vacation->start_date->toDateString() <= $date
                        && $vacation->end_date->toDateString() >= $date)) {
                        $conflictsByPerson[$id][] = $date;
                        $errors[] = "{$date}: {$name} tiene vacaciones aprobadas.";
                    }
                }

                foreach ($existing->get($date, collect()) as $operation) {
                    if ($operation->shift === $shift && ($operation->zone === $zone || $operation->vehicle === $vehicle)) {
                        $errors[] = "{$date}: la zona o el vehículo ya están programados en el turno {$shift}.";
                    }
                    $otherPeople = $operation->driver_id
                        ? [$operation->driver_id, $operation->assistant_one_id, $operation->assistant_two_id]
                        : [$operation->schedule?->driver_id, $operation->schedule?->assistant_one_id, $operation->schedule?->assistant_two_id];
                    $intersect = array_intersect($ids, array_filter($otherPeople));
                    if ($intersect !== []) {
                        foreach ($intersect as $conflictId) {
                            $conflictsByPerson[$conflictId][] = $date;
                        }
                        $errors[] = "{$date}: un integrante ya está asignado a otra programación.";
                    }
                    $assignedDnis = $operation->crews->pluck('dni')->filter()->all();
                    if ($assignedDnis !== []) {
                        foreach ($ids as $candidateId) {
                            $candDni = $people->get($candidateId)?->dni;
                            if ($candDni && in_array($candDni, $assignedDnis, true)) {
                                $conflictsByPerson[$candidateId][] = $date;
                                $errors[] = "{$date}: un integrante ya está asignado a otro recorrido.";
                            }
                        }
                    }
                }

                foreach ($planned[$date] ?? [] as $other) {
                    if (($other['shift'] === $shift && ($other['zone'] === $zone || $other['vehicle'] === $vehicle))
                        || array_intersect($ids, $other['people'])) {
                        $errors[] = "{$date}: los grupos seleccionados comparten personal, zona o vehículo.";
                    }
                }
                $planned[$date][] = ['shift' => $shift, 'zone' => $zone, 'vehicle' => $vehicle, 'people' => $ids];
            }

            // Per-person feedback message & aggregate errors
            foreach ([
                'driver' => $item['driver_id'],
                'assistant_one' => $item['assistant_one_id'],
                'assistant_two' => $item['assistant_two_id'],
            ] as $roleKey => $personId) {
                if (! $personId) {
                    continue;
                }
                $person = $people->get($personId);
                $name = $person ? trim($person->first_name.' '.$person->last_name) : "Personal #{$personId}";
                $roleLabel = match ($roleKey) {
                    'driver' => 'Conductor',
                    'assistant_one' => 'Ayudante 1',
                    'assistant_two' => 'Ayudante 2',
                };

                if (! empty($conflictsByPerson[$personId])) {
                    $uniqueDates = array_values(array_unique($conflictsByPerson[$personId]));
                    $formatted = $this->formatDatesList($uniqueDates);
                    $msg = "● Ya programado en: {$formatted}";
                    $groupFeedback[$groupId][$roleKey] = [
                        'status' => 'error',
                        'message' => $msg,
                    ];
                    $errors[] = "{$roleLabel} {$name}: Ya programado en {$formatted}";
                }
            }

            if ($existingDates !== []) {
                $formattedExisting = $this->formatDatesList(array_values(array_unique($existingDates)));
                $warnings[] = "Programaciones existentes: {$formattedExisting}";
            }

            if ($dates[$group->id] === []) {
                $daysFormatted = $this->formatWeekdays($groupWeekdays);
                $errors[] = "{$group->name}: no hay días de trabajo dentro del rango (este grupo solo trabaja los días {$daysFormatted}). Modifique las fechas o desmarque el grupo.";
            }
        }

        return [
            'errors' => array_values(array_unique($errors)),
            'warnings' => array_values(array_unique($warnings)),
            'group_feedback' => $groupFeedback,
            'uncovered_days' => array_values(array_unique($uncoveredDays)),
            'dates' => $dates,
            'skipped_holidays' => array_values(array_unique($skippedHolidays)),
            'holidays' => $holidayList,
        ];
    }

    /**
     * Valida la disponibilidad de un campo individual para Modificar Programación.
     *
     * @return array{available: bool, message: string}
     */
    public function checkField(Operation $operation, string $type, mixed $newValue): array
    {
        $date = $operation->date->toDateString();

        if ($type === 'shift') {
            $shift = Shift::where('name', $newValue)->first();
            if (! $shift || ! $shift->isActive()) {
                return ['available' => false, 'message' => 'El turno seleccionado no está disponible.'];
            }

            $conflict = Operation::whereDate('date', $date)
                ->whereKeyNot($operation->id)
                ->where('shift', $shift->name)
                ->where('status', '!=', Operation::STATUS_CANCELLED)
                ->where(function ($q) use ($operation) {
                    $q->where('zone', $operation->zone)
                        ->orWhere('vehicle', $operation->vehicle);
                })
                ->exists();

            if ($conflict) {
                return ['available' => false, 'message' => "La zona o el vehículo ya tienen una programación en el turno {$shift->name} para esta fecha."];
            }

            return ['available' => true, 'message' => 'Turno disponible para el cambio'];
        }

        if ($type === 'vehicle') {
            $vehicle = Vehicle::where('code', $newValue)->first();
            if (! $vehicle || ! $vehicle->isActive()) {
                return ['available' => false, 'message' => 'El vehículo seleccionado no está activo.'];
            }

            $crewCount = $operation->activeCrews()->count();
            if ($vehicle->occupant_capacity < $crewCount) {
                return ['available' => false, 'message' => "El vehículo {$vehicle->code} tiene capacidad para {$vehicle->occupant_capacity} personas, pero la tripulación tiene {$crewCount}."];
            }

            $conflict = Operation::whereDate('date', $date)
                ->whereKeyNot($operation->id)
                ->where('shift', $operation->shift)
                ->where('vehicle', $vehicle->code)
                ->where('status', '!=', Operation::STATUS_CANCELLED)
                ->exists();

            if ($conflict) {
                return ['available' => false, 'message' => "El vehículo {$vehicle->code} ya está programado en el turno {$operation->shift} para esta fecha."];
            }

            return ['available' => true, 'message' => 'Vehículo disponible para el cambio'];
        }

        if ($type === 'personnel') {
            $person = Personnel::with(['contracts', 'vacations', 'personnelType'])->find($newValue);
            if (! $person || ! $person->isActive()) {
                return ['available' => false, 'message' => 'El empleado seleccionado está inactivo o no existe.'];
            }

            $hasContract = $person->contracts->contains(fn ($contract) => $contract->isActive()
                && $contract->start_date->toDateString() <= $date
                && (! $contract->end_date || $contract->end_date->toDateString() >= $date));

            if (! $hasContract) {
                return ['available' => false, 'message' => "{$person->first_name} {$person->last_name} no tiene contrato vigente para esta fecha."];
            }

            if ($person->vacations->contains(fn ($v) => $v->status === 1
                && $v->start_date->toDateString() <= $date
                && $v->end_date->toDateString() >= $date)) {
                return ['available' => false, 'message' => "{$person->first_name} {$person->last_name} tiene vacaciones aprobadas en esta fecha."];
            }

            $conflict = Operation::whereDate('date', $date)
                ->whereKeyNot($operation->id)
                ->where('status', '!=', Operation::STATUS_CANCELLED)
                ->where(function ($q) use ($person) {
                    $q->where('driver_id', $person->id)
                        ->orWhere('assistant_one_id', $person->id)
                        ->orWhere('assistant_two_id', $person->id)
                        ->orWhereHas('crews', fn ($c) => $c->where('dni', $person->dni));
                })
                ->exists();

            if ($conflict) {
                return ['available' => false, 'message' => "{$person->first_name} {$person->last_name} ya está asignado(a) a otra programación en esta fecha."];
            }

            return ['available' => true, 'message' => 'Empleado disponible para el cambio'];
        }

        return ['available' => false, 'message' => 'Tipo de cambio no reconocido.'];
    }

    private function formatDatesList(array $dates): string
    {
        $formatted = array_map(fn ($d) => Carbon::parse($d)->format('d/m/Y'), $dates);
        $count = count($formatted);
        if ($count <= 3) {
            return implode(', ', $formatted);
        }

        return implode(', ', array_slice($formatted, 0, 3)).' (y '.($count - 3).' más)';
    }

    private function formatWeekdays(array $weekdays): string
    {
        $map = [
            1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles',
            4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 0 => 'Domingo',
        ];

        return implode(', ', array_map(fn ($w) => $map[$w] ?? $w, $weekdays));
    }
}
