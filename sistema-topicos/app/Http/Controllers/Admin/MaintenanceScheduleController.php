<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Maintenance;
use App\Models\MaintenanceSchedule;
use App\Models\Personnel;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MaintenanceScheduleController extends Controller
{
    public function index(Request $request, Maintenance $maintenance): View|JsonResponse
    {
        if (! $request->ajax() && ! $request->wantsJson()) {
            return view('admin.maintenances.schedules', [
                'maintenance' => $maintenance,
                'vehicles' => Vehicle::active()->orderBy('name')->get(),
                'personnel' => Personnel::active()->orderBy('first_name')->get(),
                'types' => MaintenanceSchedule::TYPES,
                'days' => MaintenanceSchedule::DAYS,
            ]);
        }

        $schedules = $maintenance->schedules()
            ->with(['vehicle', 'responsible'])
            ->withCount('days')
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get()
            ->map(fn ($schedule) => [
                'id' => $schedule->id,
                'vehicle_id' => $schedule->vehicle_id,
                'personnel_id' => $schedule->personnel_id,
                'type' => $schedule->type,
                'day_of_week' => $schedule->day_of_week,
                'start_time' => substr($schedule->start_time, 0, 5),
                'end_time' => substr($schedule->end_time, 0, 5),
                'day_name' => $schedule->dayName(),
                'type_name' => $schedule->typeName(),
                'vehicle_name' => "{$schedule->vehicle->name} ({$schedule->vehicle->plate})",
                'responsible_name' => "{$schedule->responsible->first_name} {$schedule->responsible->last_name}",
                'start_time_display' => Carbon::parse($schedule->start_time)->format('h:i a'),
                'end_time_display' => Carbon::parse($schedule->end_time)->format('h:i a'),
                'days_count' => $schedule->days_count,
            ]);

        return response()->json(['data' => $schedules]);
    }

    public function store(Request $request, Maintenance $maintenance): JsonResponse
    {
        $data = $this->validateData($request, $maintenance);

        $total = DB::transaction(function () use ($maintenance, $data) {
            $schedule = $maintenance->schedules()->create($data);
            $schedule->generateDays();

            return $schedule->days()->count();
        });

        return response()->json(['success' => true, 'message' => "Horario registrado. Se generaron {$total} días."]);
    }

    public function update(Request $request, Maintenance $maintenance, MaintenanceSchedule $schedule): JsonResponse
    {
        $data = $this->validateData($request, $maintenance, $schedule);

        DB::transaction(function () use ($schedule, $data) {
            $dayChanged = $schedule->day_of_week != $data['day_of_week'];

            $schedule->update($data);

            if ($dayChanged) {
                $schedule->generateDays();
            }
        });

        return response()->json(['success' => true, 'message' => 'Horario actualizado correctamente.']);
    }

    public function destroy(Maintenance $maintenance, MaintenanceSchedule $schedule): JsonResponse
    {
        DB::transaction(fn () => $schedule->deleteWithDays());

        return response()->json(['success' => true, 'message' => 'Horario y días generados eliminados correctamente.']);
    }

    private function validateData(Request $request, Maintenance $maintenance, ?MaintenanceSchedule $schedule = null): array
    {
        $data = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'personnel_id' => ['required', 'exists:personnels,id'],
            'type' => ['required', Rule::in(array_keys(MaintenanceSchedule::TYPES))],
            'day_of_week' => ['required', Rule::in(array_keys(MaintenanceSchedule::DAYS))],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ], [
            'vehicle_id.required' => 'Selecciona el vehículo.',
            'personnel_id.required' => 'Selecciona el responsable.',
            'type.required' => 'Selecciona el tipo de mantenimiento.',
            'day_of_week.required' => 'Selecciona el día de la semana.',
            'start_time.required' => 'Ingresa la hora de inicio.',
            'end_time.required' => 'Ingresa la hora de fin.',
            'end_time.after' => 'La hora de inicio no puede ser mayor o igual a la hora de fin.',
        ]);

        if ($maintenance->datesFor($data['day_of_week']) === []) {
            throw ValidationException::withMessages([
                'day_of_week' => 'Ese día de la semana no está dentro de las fechas del mantenimiento.',
            ]);
        }

        $overlap = $maintenance->schedules()
            ->where('vehicle_id', $data['vehicle_id'])
            ->where('day_of_week', $data['day_of_week'])
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time'])
            ->when($schedule, fn ($query) => $query->where('id', '!=', $schedule->id))
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'start_time' => 'El vehículo ya tiene un mantenimiento ese día en ese horario.',
            ]);
        }

        return $data;
    }
}
