<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Contract;
use App\Models\Operation;
use App\Models\OperationCrew;
use App\Models\Personnel;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $today = Carbon::today()->toDateString();
            $startDate = $request->has('start_date') ? $request->input('start_date') : $today;
            $endDate = $request->has('end_date') ? $request->input('end_date') : $today;

            if (! empty($startDate) && ! empty($endDate) && $startDate > $endDate) {
                return response()->json([
                    'message' => 'La fecha de inicio no puede ser posterior a la fecha de fin.',
                    'errors' => [
                        'start_date' => ['La fecha de inicio no puede ser posterior a la fecha de fin.'],
                    ],
                ], 422);
            }

            $query = Attendance::with(['personnel.personnelType', 'shift']);

            if (! empty($startDate)) {
                $query->whereDate('date', '>=', $startDate);
            }
            if (! empty($endDate)) {
                $query->whereDate('date', '<=', $endDate);
            }

            $attendances = $query
                ->orderByDesc('date')
                ->orderByDesc('time')
                ->orderByDesc('id')
                ->get()
                ->map(fn (Attendance $item) => [
                    'id' => $item->id,
                    'personnel_id' => $item->personnel_id,
                    'personnel_name' => $item->personnel ? $item->personnel->first_name.' '.$item->personnel->last_name : null,
                    'dni' => $item->personnel?->dni,
                    'shift_id' => $item->shift_id,
                    'shift_name' => $item->shift?->name,
                    'date' => $item->date?->format('Y-m-d'),
                    'time' => substr((string) $item->time, 0, 5),
                    'type' => $item->type, // 1: Ingreso, 2: Salida
                    'type_name' => $item->type === Attendance::TYPE_ENTRY ? 'Ingreso' : 'Salida',
                    'status' => $item->status, // 1: Presente, 0: Ausente
                    'status_name' => $item->status === Attendance::STATUS_PRESENT ? 'Presente' : 'Ausente',
                    'notes' => $item->notes,
                    'created_at' => $item->created_at?->format('d/m/Y H:i'),
                ]);

            return response()->json(['data' => $attendances]);
        }

        $personnel = Personnel::active()->orderBy('first_name')->get();
        $shifts = Shift::active()->orderBy('start_time')->get();

        return view('admin.attendances.index', compact('personnel', 'shifts'));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'personnel_id' => 'required|exists:personnels,id',
            'shift_id' => 'nullable|exists:shifts,id',
            'date' => 'nullable|date',
            'time' => 'nullable|string',
            'type' => 'nullable|integer|in:1,2',
            'status' => 'required|boolean',
            'notes' => 'nullable|string|max:500',
        ]);

        $now = Carbon::now();
        $currentDate = $request->filled('date')
            ? Carbon::parse($request->input('date'))->toDateString()
            : $now->toDateString();

        $this->ensureContractIsValid((int) $request->input('personnel_id'), $currentDate);

        $rawTime = $request->input('time');
        if (! empty($rawTime)) {
            $currentTime = strlen($rawTime) === 5 ? $rawTime.':00' : $rawTime;
        } else {
            $currentTime = $now->toTimeString();
        }

        // 1. Determinar el turno: priorizar el seleccionado o buscar el turno activo para la hora indicada
        $shift = null;
        if ($request->filled('shift_id')) {
            $shift = Shift::find($request->input('shift_id'));
        }

        if (! $shift) {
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
        }

        if (! $shift) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró un turno activo para la hora actual.',
            ], 422);
        }

        // 2. Determinar si es Entrada (1) o Salida (2) basándose en el historial del día y del MISMO turno.
        // Si el trabajador ya marcó en la mañana y tiene turno en la noche, en el turno noche vuelve a marcar Entrada (1).
        if ($request->filled('type')) {
            $type = (int) $request->input('type');
        } elseif (! $request->boolean('status')) {
            $type = Attendance::TYPE_ENTRY;
        } else {
            $lastAttendance = Attendance::where('personnel_id', $request->personnel_id)
                ->whereDate('date', $currentDate)
                ->where('shift_id', $shift->id)
                ->orderByDesc('time')
                ->orderByDesc('id')
                ->first();

            $type = (! $lastAttendance || $lastAttendance->type === Attendance::TYPE_EXIT || (int) $lastAttendance->status === Attendance::STATUS_ABSENT)
                ? Attendance::TYPE_ENTRY
                : Attendance::TYPE_EXIT;
        }

        // 3. Guardar el registro
        $attendance = Attendance::create([
            'personnel_id' => $request->personnel_id,
            'shift_id' => $shift->id,
            'date' => $currentDate,
            'time' => $currentTime,
            'type' => $type,
            'status' => $request->status,
            'notes' => $request->notes,
        ]);

        // 4. Sincronizar inmediatamente las programaciones del día para reflejar el cambio en Dashboard y Operaciones
        $this->syncOperationsForDate($currentDate);

        $typeName = $type === Attendance::TYPE_ENTRY ? 'Entrada' : 'Salida';
        $statusName = (int) $attendance->status === Attendance::STATUS_PRESENT ? 'Presente' : 'Ausente';

        return response()->json([
            'success' => true,
            'message' => "Asistencia registrada correctamente en {$shift->name} como {$typeName} ({$statusName}).",
            'data' => $attendance,
        ]);
    }

    public function update(Request $request, Attendance $attendance): JsonResponse|RedirectResponse
    {
        $request->validate([
            'personnel_id' => 'required|exists:personnels,id',
            'shift_id' => 'nullable|exists:shifts,id',
            'date' => 'nullable|date',
            'time' => 'nullable|string',
            'type' => 'nullable|integer|in:1,2',
            'status' => 'required|boolean',
            'notes' => 'nullable|string|max:500',
        ]);

        $previousDate = $attendance->date?->format('Y-m-d') ?? today()->toDateString();
        $newDate = $request->filled('date')
            ? Carbon::parse($request->input('date'))->toDateString()
            : $previousDate;

        $this->ensureContractIsValid((int) $request->input('personnel_id'), $newDate);

        $rawTime = $request->input('time');
        $newTime = ! empty($rawTime)
            ? (strlen($rawTime) === 5 ? $rawTime.':00' : $rawTime)
            : $attendance->time;

        $shiftId = $request->filled('shift_id') ? (int) $request->input('shift_id') : $attendance->shift_id;
        $type = $request->filled('type') ? (int) $request->input('type') : $attendance->type;

        $attendance->update([
            'personnel_id' => $request->personnel_id,
            'shift_id' => $shiftId,
            'date' => $newDate,
            'time' => $newTime,
            'type' => $type,
            'status' => $request->status,
            'notes' => $request->notes,
        ]);

        $this->syncOperationsForDate($previousDate);
        if ($newDate !== $previousDate) {
            $this->syncOperationsForDate($newDate);
        }

        return $this->respond($request, 'Asistencia actualizada y reflejada en las programaciones.', $attendance);
    }

    public function destroy(Request $request, Attendance $attendance): JsonResponse|RedirectResponse
    {
        $dateStr = $attendance->date?->format('Y-m-d') ?? today()->toDateString();
        $personnelId = $attendance->personnel_id;
        $shiftId = $attendance->shift_id;

        $attendance->delete();

        // Si ya no quedan asistencias presentes para este trabajador en ese turno y fecha, marcar como faltante en la programación
        $remaining = Attendance::where('personnel_id', $personnelId)
            ->whereDate('date', $dateStr)
            ->when($shiftId, fn ($q) => $q->where('shift_id', $shiftId))
            ->exists();

        if (! $remaining) {
            OperationCrew::where('personnel_id', $personnelId)
                ->where('is_active', true)
                ->whereHas('operation', function ($q) use ($dateStr, $shiftId) {
                    $q->whereDate('date', $dateStr)
                        ->when($shiftId, fn ($sq) => $sq->where('shift_id', $shiftId));
                })
                ->update(['attendance_status' => 'falto']);
        }

        $this->syncOperationsForDate($dateStr);

        return $this->respond($request, 'Asistencia eliminada correctamente.', null);
    }

    /**
     * REGLA DE NEGOCIO: solo se registra asistencia en fechas cubiertas por un contrato vigente del trabajador.
     */
    private function ensureContractIsValid(int $personnelId, string $date): void
    {
        $hasContract = Contract::where('personnel_id', $personnelId)->validOn($date)->exists();

        if (! $hasContract) {
            throw ValidationException::withMessages([
                'date' => 'El trabajador no tiene un contrato vigente el '.Carbon::parse($date)->format('d/m/Y').'.',
            ]);
        }
    }

    /**
     * Sincroniza todas las operaciones programadas en la fecha indicada.
     */
    private function syncOperationsForDate(string $dateStr): void
    {
        $operations = Operation::whereDate('date', $dateStr)
            ->whereNotIn('status', [Operation::STATUS_CANCELLED])
            ->get();

        foreach ($operations as $operation) {
            $operation->syncCrewAttendances();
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

        return redirect()->route('admin.attendances.index')
            ->with($success ? 'success' : 'error', $message);
    }
}
