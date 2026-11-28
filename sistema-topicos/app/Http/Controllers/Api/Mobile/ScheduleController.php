<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Operation;
use App\Models\Personnel;
use App\Support\MobileOperationPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $driver = $request->user();

        $operations = MobileOperationPresenter::forDriver($driver)
            ->with(MobileOperationPresenter::WITH)
            ->where(fn ($query) => $query
                ->where('status', Operation::STATUS_IN_PROGRESS)
                ->orWhere(fn ($pending) => $pending
                    ->whereDate('date', '>=', today())
                    ->whereIn('status', [Operation::STATUS_SCHEDULED, Operation::STATUS_RESCHEDULED])))
            ->orderBy('date')
            ->orderBy('scheduled_start_time')
            ->limit(60)
            ->get();

        return response()->json($operations->map(fn (Operation $op) => MobileOperationPresenter::schedule($op))->values());
    }

    public function today(Request $request): JsonResponse
    {
        $driver = $request->user();
        $base = MobileOperationPresenter::forDriver($driver);

        $operation = (clone $base)->where('status', Operation::STATUS_IN_PROGRESS)->latest('real_start_time')->first()
            ?? (clone $base)->whereDate('date', today())
                ->whereIn('status', [Operation::STATUS_SCHEDULED, Operation::STATUS_RESCHEDULED])
                ->orderBy('scheduled_start_time')
                ->first();

        return $this->detail($driver, $operation);
    }

    public function show(Request $request, Operation $operation): JsonResponse
    {
        $driver = $request->user();
        abort_unless(MobileOperationPresenter::forDriver($driver)->whereKey($operation->id)->exists(), 404, 'Programación no encontrada.');

        return $this->detail($driver, $operation);
    }

    public function markAttendance(Request $request, Operation $operation): JsonResponse
    {
        $driver = $request->user();
        abort_unless(MobileOperationPresenter::forDriver($driver)->whereKey($operation->id)->exists(), 404, 'Programación no encontrada.');

        if (! $operation->date?->isToday()) {
            return response()->json(['message' => 'Solo puedes marcar tu asistencia el día de la programación.'], 422);
        }
        if (in_array($operation->status, [Operation::STATUS_FINISHED, Operation::STATUS_CANCELLED], true)) {
            return response()->json(['message' => 'La programación ya fue finalizada o cancelada.'], 422);
        }

        $shiftId = $operation->resolveShiftId();
        $alreadyPresent = Attendance::where('personnel_id', $driver->id)
            ->whereDate('date', today())
            ->when($shiftId, fn ($q) => $q->where('shift_id', $shiftId))
            ->where('status', Attendance::STATUS_PRESENT)
            ->exists();

        if ($alreadyPresent) {
            return response()->json(['message' => 'Ya registraste tu asistencia para este turno.'], 422);
        }

        Attendance::create([
            'personnel_id' => $driver->id,
            'shift_id' => $shiftId,
            'date' => today()->toDateString(),
            'time' => now()->format('H:i:s'),
            'type' => Attendance::TYPE_ENTRY,
            'status' => Attendance::STATUS_PRESENT,
            'notes' => "Marcada desde la app del conductor ({$operation->code})",
        ]);

        return $this->detail($driver, $operation->fresh());
    }

    private function detail(Personnel $driver, ?Operation $operation): JsonResponse
    {
        if (! $operation) {
            return response()->json([
                'date' => today()->toDateString(),
                'schedule' => null,
                'attendance' => [],
                'all_present' => false,
                'active_route_id' => null,
                'blocking_reasons' => [],
                'can_mark_attendance' => false,
            ]);
        }

        $operation->syncCrewAttendances();
        $operation->load(MobileOperationPresenter::WITH);

        $attendance = MobileOperationPresenter::attendance($operation, $driver);
        $allPresent = $attendance !== [] && collect($attendance)->every(fn ($row) => $row['status'] === 'present');

        $reasons = [];
        if (in_array($operation->status, [Operation::STATUS_SCHEDULED, Operation::STATUS_RESCHEDULED], true)) {
            if (! $operation->date?->isToday()) {
                $reasons[] = 'Solo puedes iniciar el recorrido el día programado.';
            } else {
                $operation->canStart($reasons);
            }
        }

        return response()->json([
            'date' => $operation->date?->toDateString() ?? today()->toDateString(),
            'schedule' => MobileOperationPresenter::schedule($operation),
            'attendance' => $attendance,
            'all_present' => $allPresent,
            'active_route_id' => $operation->isInProgress() ? $operation->id : null,
            'blocking_reasons' => array_values($reasons),
            'can_mark_attendance' => $operation->date?->isToday()
                && ! in_array($operation->status, [Operation::STATUS_FINISHED, Operation::STATUS_CANCELLED], true)
                && collect($attendance)->contains(fn ($row) => $row['is_me'] && $row['status'] !== 'present'),
        ]);
    }
}
