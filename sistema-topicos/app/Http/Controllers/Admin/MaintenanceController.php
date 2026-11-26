<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Maintenance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if (! $request->ajax() && ! $request->wantsJson()) {
            return view('admin.maintenances.index');
        }

        $maintenances = Maintenance::withCount('schedules')
            ->orderByDesc('start_date')
            ->get()
            ->map(fn ($maintenance) => [
                'id' => $maintenance->id,
                'name' => $maintenance->name,
                'start_date' => $maintenance->start_date->format('Y-m-d'),
                'end_date' => $maintenance->end_date->format('Y-m-d'),
                'start_date_display' => $maintenance->start_date->format('d/m/Y'),
                'end_date_display' => $maintenance->end_date->format('d/m/Y'),
                'schedules_count' => $maintenance->schedules_count,
            ]);

        return response()->json(['data' => $maintenances]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateData($request);

        Maintenance::create($data);

        return response()->json(['success' => true, 'message' => 'Mantenimiento registrado correctamente.']);
    }

    public function update(Request $request, Maintenance $maintenance): JsonResponse
    {
        $data = $this->validateData($request, $maintenance);

        DB::transaction(function () use ($maintenance, $data) {
            $maintenance->update($data);

            foreach ($maintenance->schedules as $schedule) {
                $schedule->generateDays();
            }
        });

        return response()->json(['success' => true, 'message' => 'Mantenimiento actualizado correctamente.']);
    }

    public function destroy(Maintenance $maintenance): JsonResponse
    {
        if ($maintenance->schedules()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar porque tiene horarios registrados. Elimina primero sus horarios.',
            ], 422);
        }

        $maintenance->delete();

        return response()->json(['success' => true, 'message' => 'Mantenimiento eliminado correctamente.']);
    }

    private function validateData(Request $request, ?Maintenance $maintenance = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ], [
            'name.required' => 'Ingresa el nombre del mantenimiento.',
            'start_date.required' => 'Selecciona la fecha de inicio.',
            'end_date.required' => 'Selecciona la fecha de fin.',
            'end_date.after_or_equal' => 'La fecha de inicio no puede ser mayor a la fecha de fin.',
        ]);

        $overlap = Maintenance::whereDate('start_date', '<=', $data['end_date'])
            ->whereDate('end_date', '>=', $data['start_date'])
            ->when($maintenance, fn ($query) => $query->where('id', '!=', $maintenance->id))
            ->first();

        if ($overlap) {
            throw ValidationException::withMessages([
                'start_date' => "Las fechas se cruzan con el mantenimiento {$overlap->name}.",
            ]);
        }

        if ($maintenance) {
            foreach ($maintenance->schedules as $schedule) {
                if (Maintenance::datesBetween($data['start_date'], $data['end_date'], $schedule->day_of_week) === []) {
                    throw ValidationException::withMessages([
                        'end_date' => "El nuevo rango no tiene ningún {$schedule->dayName()} y hay horarios ese día.",
                    ]);
                }
            }
        }

        return $data;
    }
}
