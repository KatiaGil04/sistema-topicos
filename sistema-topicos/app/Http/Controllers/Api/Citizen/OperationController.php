<?php

namespace App\Http\Controllers\Api\Citizen;

use App\Http\Controllers\Controller;
use App\Models\Citizen;
use App\Models\Operation;
use App\Models\ServiceRating;
use App\Support\CitizenOperationPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class OperationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $citizen = $request->user();
        $month = isset($data['month']) ? Carbon::createFromFormat('Y-m-d', $data['month'].'-01') : today()->startOfMonth();

        if (! $citizen->zone_id) {
            return response()->json(['month' => $month->format('Y-m'), 'zone' => null, 'schedules' => []]);
        }

        $operations = Operation::with([...CitizenOperationPresenter::WITH, 'ratings'])
            ->where('zone_id', $citizen->zone_id)
            ->whereDate('date', '>=', $month->copy()->startOfMonth()->toDateString())
            ->whereDate('date', '<=', $month->copy()->endOfMonth()->toDateString())
            ->orderBy('date')->orderBy('scheduled_start_time')
            ->get();

        return response()->json([
            'month' => $month->format('Y-m'),
            'zone' => CitizenOperationPresenter::zone($citizen->zone),
            'schedules' => $operations->map(fn (Operation $op) => CitizenOperationPresenter::summary($op, $citizen))->values(),
        ]);
    }

    public function show(Request $request, Operation $operation): JsonResponse
    {
        $operation->load([...CitizenOperationPresenter::WITH, 'ratings']);

        return response()->json(CitizenOperationPresenter::detail($operation, $request->user()));
    }

    public function tracking(Operation $operation): JsonResponse
    {
        $operation->load(['zoneModel.sector', 'vehicleModel']);

        return response()->json(CitizenOperationPresenter::tracking($operation));
    }

    public function rate(Request $request, Operation $operation): JsonResponse
    {
        $citizen = $request->user();

        if ($operation->status !== Operation::STATUS_FINISHED) {
            return response()->json(['message' => 'Solo puedes calificar un recorrido finalizado.'], 422);
        }

        if (! CitizenOperationPresenter::canRate($operation, $citizen)) {
            return response()->json(['message' => 'Solo puedes calificar los recorridos de tu zona.'], 403);
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ], ['rating.required' => 'Selecciona de 1 a 5 estrellas.']);

        ServiceRating::updateOrCreate(
            ['operation_id' => $operation->id, 'citizen_id' => $citizen->id],
            ['rating' => $data['rating'], 'comment' => filled($data['comment'] ?? null) ? trim($data['comment']) : null],
        );

        $operation->load([...CitizenOperationPresenter::WITH, 'ratings']);

        return response()->json(CitizenOperationPresenter::detail($operation, $citizen));
    }

    public function history(Request $request): JsonResponse
    {
        $citizen = $request->user();

        $operations = Operation::with([...CitizenOperationPresenter::WITH, 'ratings'])
            ->where('status', Operation::STATUS_FINISHED)
            ->where(fn ($query) => $query
                ->when($citizen->zone_id, fn ($q) => $q->where('zone_id', $citizen->zone_id))
                ->orWhereHas('ratings', fn ($q) => $q->where('citizen_id', $citizen->id)))
            ->orderByDesc('date')->orderByDesc('real_end_time')
            ->limit(60)
            ->get();

        return response()->json($operations->map(fn (Operation $op) => CitizenOperationPresenter::summary($op, $citizen))->values());
    }
}
