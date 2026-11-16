<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Personnel;
use App\Models\Vacation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VacationController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $vacations = Vacation::with('personnel')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get();

            $approvedDays = $vacations
                ->where('status', Vacation::STATUS_APPROVED)
                ->groupBy(fn (Vacation $item) => $item->personnel_id.'-'.$item->start_date->year)
                ->map(fn ($group) => $group->sum('days_requested'));

            $data = $vacations->map(fn (Vacation $item) => [
                'id' => $item->id,
                'personnel_id' => $item->personnel_id,
                'personnel_name' => $item->personnel ? $item->personnel->first_name.' '.$item->personnel->last_name : null,
                'personnel' => $item->personnel ? [
                    'full_name' => $item->personnel->first_name.' '.$item->personnel->last_name,
                    'dni' => $item->personnel->dni,
                ] : null,
                'days_requested' => $item->days_requested,
                'start_date' => $item->start_date?->format('Y-m-d'),
                'end_date' => $item->end_date?->format('Y-m-d'),
                'notes' => $item->notes,
                'status' => $item->status,
                'status_label' => $item->statusLabel(),
                'year' => $item->start_date?->year,
                'available_days' => max(0, Vacation::DAYS_PER_YEAR - (int) $approvedDays->get($item->personnel_id.'-'.$item->start_date->year, 0)),
                'created_at' => $item->created_at?->format('d/m/Y'),
                'created_at_sort' => $item->created_at?->format('Y-m-d H:i:s'),
                'updated_at' => $item->updated_at?->format('d/m/Y'),
                'updated_at_sort' => $item->updated_at?->format('Y-m-d H:i:s'),
                'created_at_full' => $item->created_at?->format('d/m/Y H:i'),
                'updated_at_full' => $item->updated_at?->format('d/m/Y H:i'),
            ]);

            return response()->json(['data' => $data]);
        }

        $personnelList = Personnel::eligibleForVacation()->orderBy('first_name')->get();

        return view('admin.vacations.index', compact('personnelList'));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $this->validateVacation($request);
        $validated['status'] = Vacation::STATUS_PENDING;

        $vacation = Vacation::create($validated);
        $vacation->load('personnel');

        return $this->respond($request, 'Solicitud de vacaciones registrada correctamente.', $vacation);
    }

    public function update(Request $request, Vacation $vacation): JsonResponse|RedirectResponse
    {
        if (! $vacation->isPending()) {
            return $this->notPendingResponse($request, 'editar');
        }

        $validated = $this->validateVacation($request, $vacation);

        $vacation->update($validated);
        $vacation->load('personnel');

        return $this->respond($request, 'Solicitud de vacaciones actualizada correctamente.', $vacation->fresh());
    }

    /**
     * Al aprobar, los días solicitados se descuentan de los días disponibles del año
     * (se calculan como Vacation::DAYS_PER_YEAR menos los días de solicitudes aprobadas).
     */
    public function approve(Request $request, Vacation $vacation): JsonResponse|RedirectResponse
    {
        if (! $vacation->isPending()) {
            return $this->notPendingResponse($request, 'aprobar');
        }

        $error = DB::transaction(function () use ($vacation): ?string {
            Personnel::whereKey($vacation->personnel_id)->lockForUpdate()->first();

            $year = $vacation->start_date->year;
            $available = Vacation::availableDaysFor($vacation->personnel_id, $year);

            if ($vacation->days_requested > $available) {
                return "No se puede aprobar: el personal solo tiene {$available} día(s) disponible(s) en {$year}.";
            }

            $vacation->update([
                'status' => Vacation::STATUS_APPROVED,
                'reviewed_at' => now(),
            ]);

            return null;
        });

        if ($error !== null) {
            return $this->respond($request, $error, null, success: false, status: 422);
        }

        $vacation->load('personnel');

        return $this->respond($request, 'Solicitud aprobada. Los días se descontaron de los disponibles del año.', $vacation->fresh());
    }

    /**
     * Al rechazar, los días solicitados no se descuentan de los días disponibles.
     */
    public function reject(Request $request, Vacation $vacation): JsonResponse|RedirectResponse
    {
        if (! $vacation->isPending()) {
            return $this->notPendingResponse($request, 'rechazar');
        }

        $vacation->update([
            'status' => Vacation::STATUS_REJECTED,
            'reviewed_at' => now(),
        ]);
        $vacation->load('personnel');

        return $this->respond($request, 'Solicitud rechazada.', $vacation->fresh());
    }

    public function destroy(Request $request, Vacation $vacation): JsonResponse|RedirectResponse
    {
        if (! $vacation->isPending()) {
            return $this->notPendingResponse($request, 'eliminar');
        }

        $vacation->delete();

        return $this->respond($request, 'Solicitud de vacaciones eliminada correctamente.', null);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateVacation(Request $request, ?Vacation $vacation = null): array
    {
        $validated = $request->validate([
            'personnel_id' => 'required|exists:personnels,id',
            'days_requested' => 'required|integer|min:1|max:'.Vacation::DAYS_PER_YEAR,
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'notes' => 'nullable|string|max:500',
        ]);

        $start = Carbon::parse($validated['start_date'])->startOfDay();
        $end = Carbon::parse($validated['end_date'])->startOfDay();

        if ($validated['days_requested'] > $start->diffInDays($end) + 1) {
            throw ValidationException::withMessages([
                'days_requested' => 'Los días solicitados no pueden superar los días del rango de fechas.',
            ]);
        }

        $this->ensureIsEligible((int) $validated['personnel_id']);
        $this->ensureDatesDoNotOverlap((int) $validated['personnel_id'], $start, $end, $vacation);

        return $validated;
    }

    /**
     * REGLA DE NEGOCIO: solo el personal con contrato activo Permanente o Nombrado
     * (tipos de contrato sin fecha de fin) puede solicitar vacaciones.
     *
     * @throws ValidationException
     */
    private function ensureIsEligible(int $personnelId): void
    {
        $isEligible = Personnel::eligibleForVacation()->whereKey($personnelId)->exists();

        if (! $isEligible) {
            throw ValidationException::withMessages([
                'personnel_id' => 'Solo el personal nombrado o con contrato permanente activo puede solicitar vacaciones.',
            ]);
        }
    }

    /**
     * REGLA DE NEGOCIO: las fechas no pueden coincidir con otras solicitudes pendientes o aprobadas.
     *
     * @throws ValidationException
     */
    private function ensureDatesDoNotOverlap(int $personnelId, Carbon $start, Carbon $end, ?Vacation $vacation): void
    {
        $overlaps = Vacation::occupyingDates()
            ->where('personnel_id', $personnelId)
            ->overlapping($start, $end)
            ->when($vacation, fn ($query) => $query->whereKeyNot($vacation->getKey()))
            ->exists();

        if ($overlaps) {
            throw ValidationException::withMessages([
                'start_date' => 'Las fechas coinciden con otra solicitud de vacaciones pendiente o aprobada del personal.',
            ]);
        }
    }

    private function notPendingResponse(Request $request, string $action): JsonResponse|RedirectResponse
    {
        return $this->respond(
            $request,
            "No se puede {$action}: solo las solicitudes pendientes permiten esta acción.",
            null,
            success: false,
            status: 422,
        );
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

        return redirect()->route('admin.vacations.index')
            ->with($success ? 'success' : 'error', $message);
    }
}
