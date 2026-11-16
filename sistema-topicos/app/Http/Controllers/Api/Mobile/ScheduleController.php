<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Operation;
use App\Models\Personnel;
use App\Support\MobileOperationPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Pantallas "Mis programaciones" y "Programación de hoy" de la app móvil (Avance 08).
 */
class ScheduleController extends Controller
{
    /** Programaciones vigentes del conductor (hoy y próximas), ordenadas por fecha. */
    public function index(Request $request): JsonResponse
    {
        /** @var Personnel $driver */
        $driver = $request->user();

        $operations = MobileOperationPresenter::forDriver($driver)
            ->with(MobileOperationPresenter::WITH)
            ->where(fn ($query) => $query
                // El recorrido en curso aparece aunque sea de ayer (turno noche que cruza la medianoche).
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

    /**
     * Programación del día con la asistencia del personal: el recorrido en curso del
     * conductor o, si no hay, su próxima programación de hoy.
     */
    public function today(Request $request): JsonResponse
    {
        /** @var Personnel $driver */
        $driver = $request->user();
        $base = MobileOperationPresenter::forDriver($driver);

        $operation = (clone $base)->where('status', Operation::STATUS_IN_PROGRESS)->latest('real_start_time')->first()
            ?? (clone $base)->whereDate('date', today())
                ->whereIn('status', [Operation::STATUS_SCHEDULED, Operation::STATUS_RESCHEDULED])
                ->orderBy('scheduled_start_time')
                ->first();

        return $this->detail($driver, $operation);
    }

    /** Lo mismo que today(), para una programación elegida en "Mis programaciones". */
    public function show(Request $request, Operation $operation): JsonResponse
    {
        /** @var Personnel $driver */
        $driver = $request->user();
        abort_unless(MobileOperationPresenter::forDriver($driver)->whereKey($operation->id)->exists(), 404, 'Programación no encontrada.');

        return $this->detail($driver, $operation);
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
            ]);
        }

        // Misma fuente de asistencia que el panel web: marcaciones reales → operation_crews.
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
        ]);
    }
}
