<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Operation;
use App\Models\OperationGpsPoint;
use App\Models\Personnel;
use App\Support\MobileOperationPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class RouteController extends Controller
{
    private const MAX_POINTS_PER_REQUEST = 500;

    public function index(Request $request): JsonResponse
    {
        $operations = MobileOperationPresenter::forDriver($request->user())
            ->with(MobileOperationPresenter::WITH)
            ->whereIn('status', [Operation::STATUS_FINISHED, Operation::STATUS_CANCELLED])
            ->orderByDesc('date')
            ->orderByDesc('real_start_time')
            ->limit(100)
            ->get();

        return response()->json($operations->map(fn (Operation $op) => MobileOperationPresenter::route($op))->values());
    }

    public function show(Request $request, Operation $operation): JsonResponse
    {
        $this->ensureOwner($request->user(), $operation);
        $operation->load(MobileOperationPresenter::WITH);

        return response()->json(MobileOperationPresenter::routeWithPoints($operation));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['schedule_id' => ['required', 'integer']]);

        $driver = $request->user();
        $operation = MobileOperationPresenter::forDriver($driver)->find($data['schedule_id']);
        abort_unless($operation, 404, 'Programación no encontrada.');

        if ($operation->isInProgress()) {
            $operation->load(MobileOperationPresenter::WITH);

            return response()->json(['route' => MobileOperationPresenter::route($operation)]);
        }

        if (! $operation->date?->isToday()) {
            throw ValidationException::withMessages(['schedule_id' => 'Solo puedes iniciar el recorrido el día programado.']);
        }

        $otherInProgress = MobileOperationPresenter::forDriver($driver)
            ->where('status', Operation::STATUS_IN_PROGRESS)
            ->whereKeyNot($operation->id)
            ->exists();
        if ($otherInProgress) {
            throw ValidationException::withMessages(['schedule_id' => 'Ya tienes otro recorrido en curso. Finalízalo primero.']);
        }

        $operation->syncCrewAttendances();
        $operation->load('activeCrews.personnel', 'vehicleModel');

        $reasons = [];
        if (! $operation->canStart($reasons)) {
            throw ValidationException::withMessages(['schedule_id' => $reasons]);
        }

        $operation->start();
        $operation->load(MobileOperationPresenter::WITH);

        return response()->json(['route' => MobileOperationPresenter::route($operation)], 201);
    }

    public function storePoints(Request $request, Operation $operation): JsonResponse
    {
        $this->ensureOwner($request->user(), $operation);

        if (! $operation->isInProgress()) {
            throw ValidationException::withMessages(['points' => "El recorrido {$operation->code} no está en curso (estado: {$operation->status})."]);
        }

        $data = $request->validate([
            'points' => ['required', 'array', 'min:1', 'max:'.self::MAX_POINTS_PER_REQUEST],
            'points.*.latitude' => ['required', 'numeric', 'between:-90,90'],
            'points.*.longitude' => ['required', 'numeric', 'between:-180,180'],
            'points.*.speed' => ['nullable', 'numeric'],
            'points.*.recorded_at' => ['nullable', 'date'],
        ]);

        $now = now();
        $timezone = config('app.timezone');
        $rows = array_map(fn (array $point) => [
            'operation_id' => $operation->id,
            'latitude' => round((float) $point['latitude'], 7),
            'longitude' => round((float) $point['longitude'], 7),
            'speed' => isset($point['speed']) ? max(0, min(999.99, round((float) $point['speed'], 2))) : null,
            'recorded_at' => isset($point['recorded_at'])
                ? Carbon::parse($point['recorded_at'])->setTimezone($timezone)->format('Y-m-d H:i:s')
                : $now->format('Y-m-d H:i:s'),
            'created_at' => $now,
            'updated_at' => $now,
        ], $data['points']);

        OperationGpsPoint::insert($rows);

        return response()->json(['saved' => count($rows)]);
    }

    public function finish(Request $request, Operation $operation): JsonResponse
    {
        $this->ensureOwner($request->user(), $operation);

        $data = $request->validate([
            'observation' => ['required', 'string', 'max:500'],
        ], [], ['observation' => 'observación']);

        if ($operation->status === Operation::STATUS_FINISHED) {
            $operation->load(MobileOperationPresenter::WITH);

            return response()->json(MobileOperationPresenter::route($operation));
        }

        if (! $operation->isInProgress()) {
            throw ValidationException::withMessages(['observation' => "Solo se puede finalizar un recorrido en curso (estado actual: {$operation->status})."]);
        }

        $operation->forceFill(['driver_observation' => trim($data['observation'])])->save();
        $operation->finish();
        $operation->load(MobileOperationPresenter::WITH);

        return response()->json(MobileOperationPresenter::route($operation));
    }

    private function ensureOwner(Personnel $driver, Operation $operation): void
    {
        abort_unless(
            MobileOperationPresenter::forDriver($driver)->whereKey($operation->id)->exists(),
            404,
            'Recorrido no encontrado.'
        );
    }
}
