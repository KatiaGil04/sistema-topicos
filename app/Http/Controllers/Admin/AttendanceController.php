<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Personnel;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $attendances = Attendance::with(['personnel.personnelType', 'shift'])
                ->orderByDesc('date')
                ->orderByDesc('time')
                ->get()
                ->map(fn (Attendance $item) => [
                    'id' => $item->id,
                    'personnel_id' => $item->personnel_id,
                    'personnel_name' => $item->personnel ? $item->personnel->first_name.' '.$item->personnel->last_name : null,
                    'dni' => $item->personnel?->dni,
                    'shift_id' => $item->shift_id,
                    'shift_name' => $item->shift?->name,
                    'date' => $item->date?->format('Y-m-d'),
                    'time' => $item->time,
                    'type' => $item->type, // 1: Ingreso, 2: Salida
                    'type_name' => $item->type === Attendance::TYPE_ENTRY ? 'Ingreso' : 'Salida',
                    'status' => $item->status, // 1: Presente, 0: Ausente
                    'status_name' => $item->status === Attendance::STATUS_PRESENT ? 'Presente' : 'Ausente',
                    'notes' => $item->notes,
                    'created_at' => $item->created_at?->format('d/m/Y H:i'),
                ]);

            return response()->json(['data' => $attendances]);
        }

        $personnel = Personnel::active()->get();
        $shifts = Shift::active()->get();

        return view('admin.attendances.index', compact('personnel', 'shifts'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'personnel_id' => 'required|exists:personnels,id',
            'status' => 'required|boolean',
            'notes' => 'nullable|string|max:500',
        ]);

        $now = Carbon::now();
        $currentDate = $now->toDateString();
        $currentTime = $now->toTimeString(); // '02:00:00'

        // 1. Buscar turno activo usando whereColumn para comparar columnas correctamente
        $shift = Shift::where(function ($query) use ($currentTime) {
            $query->whereColumn('start_time', '<=', 'end_time') // Turnos normales (ej. 06:00 a 14:00)
                ->where('start_time', '<=', $currentTime)
                ->where('end_time', '>=', $currentTime);
        })->orWhere(function ($query) use ($currentTime) {
            $query->whereColumn('start_time', '>', 'end_time') // Turnos nocturnos que cruzan la medianoche (22:00 a 06:00)
                ->where(function ($q) use ($currentTime) {
                    $q->where('start_time', '<=', $currentTime)
                        ->orWhere('end_time', '>=', $currentTime);
                });
        })->first();

        if (! $shift) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró un turno activo para la hora actual.',
            ], 422);
        }

        // 2. Determinar si es Entrada (1) o Salida (2) basándose en el historial del día
        // Buscamos la última marcación del empleado el día de hoy
        $lastAttendance = Attendance::where('personnel_id', $request->personnel_id)
            ->where('date', $currentDate)
            ->latest('time')
            ->first();

        // Si no hay registros hoy -> Es Entrada (1). Si ya marcó entrada -> Es Salida (2)
        $type = (! $lastAttendance || $lastAttendance->type == 2) ? 1 : 2;

        // 3. Guardar el registro
        Attendance::create([
            'personnel_id' => $request->personnel_id,
            'shift_id' => $shift->id,
            'date' => $currentDate,
            'time' => $currentTime,
            'type' => $type,
            'status' => $request->status,
            'notes' => $request->notes,
        ]);

        $typeName = $type == 1 ? 'Entrada' : 'Salida';

        return response()->json([
            'success' => true,
            'message' => "Asistencia registrada correctamente como {$typeName}.",
        ]);
    }

    public function destroy(Request $request, Attendance $attendance): JsonResponse|RedirectResponse
    {
        $attendance->delete();

        return $this->respond($request, 'Asistencia eliminada correctamente.', null);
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

        return redirect()->route('admin.attendances.index')
            ->with($success ? 'success' : 'error', $message);
    }
}
