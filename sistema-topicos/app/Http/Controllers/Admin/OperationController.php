<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\Operation;
use App\Models\OperationCrew;
use App\Models\OperationGpsPoint;
use App\Models\OperationSubstitution;
use App\Models\Personnel;
use App\Models\Shift;
use App\Models\Vehicle;
use App\Models\Zone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OperationController extends Controller
{
    /**
     * Operación del día e inicio de recorrido (Fila 10 / N° 6).
     */
    public function index(Request $request): View
    {
        $query = Operation::with(['activeCrews.personnel', 'substitutions', 'gpsPoints', 'vehicleModel', 'zoneModel']);

        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        } else {
            $query->whereDate('date', today());
        }

        if ($request->filled('shift')) {
            $query->where('shift', 'like', "%{$request->shift}%");
        }

        if ($request->filled('zone')) {
            $query->where('zone', 'like', "%{$request->zone}%");
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $operations = $query->orderBy('scheduled_start_time')->get();

        // Sincronizar asistencias con registros reales de Attendance si existen para la fecha
        foreach ($operations as $op) {
            if (in_array($op->status, [Operation::STATUS_SCHEDULED, Operation::STATUS_RESCHEDULED], true)) {
                $op->syncCrewAttendances();
            }
        }

        $operations->load('activeCrews.personnel');

        // Resumen
        $totalToday = $operations->count();
        $inProgress = $operations->where('status', Operation::STATUS_IN_PROGRESS)->count();
        $completed = $operations->where('status', Operation::STATUS_FINISHED)->count();
        $pending = $operations->whereIn('status', [Operation::STATUS_SCHEDULED, Operation::STATUS_RESCHEDULED])->count();

        $availableShifts = Shift::where('status', 1)->orderBy('name')->get();
        $availableZones = Zone::active()->orderBy('name')->get();
        $targetDate = $request->input('date', today()->format('Y-m-d'));
        $availablePersonnel = Personnel::active()
            ->notOnVacationOn($targetDate)
            ->with('personnelType')
            ->orderBy('first_name')
            ->get();
        $availableVehicles = Vehicle::where('status', 1)->with('model')->orderBy('code')->get();

        return view('admin.operations.index', compact(
            'operations',
            'totalToday',
            'inProgress',
            'completed',
            'pending',
            'availableShifts',
            'availableZones',
            'availablePersonnel',
            'availableVehicles'
        ));
    }

    /**
     * Inicia el recorrido con validación de requisitos según SCRUM (Fila 10 / N° 6).
     */
    public function start(Request $request, Operation $operation): RedirectResponse
    {
        $reasons = [];
        if (! $operation->canStart($reasons)) {
            return redirect()->route('admin.operations.index')
                ->with('error', 'No se puede iniciar el recorrido:')
                ->with('start_errors', $reasons);
        }

        $operation->start();

        return redirect()->route('admin.operations.tracking', $operation)
            ->with('success', "Recorrido de la operación {$operation->code} iniciado exitosamente.");
    }

    /**
     * Pantalla de Recorrido en Curso (Fila 5 / N° 8 - Móvil).
     */
    public function tracking(Operation $operation): View|RedirectResponse
    {
        // La pantalla envía GPS cada 15 s: solo tiene sentido con el recorrido en curso.
        if (! $operation->isInProgress()) {
            return redirect()->route('admin.operations.show', $operation)
                ->with('error', "La operación {$operation->code} no tiene un recorrido en curso.");
        }

        $operation->load(['activeCrews', 'substitutions', 'gpsPoints']);

        // Buscar incidencias reportadas en esta operación, zona o vehículo
        $relatedIncidents = Incident::where('operation_id', $operation->id)
            ->orWhere('vehicle', $operation->vehicle)
            ->orWhere('zone', $operation->zone)
            ->orderByDesc('reported_at')
            ->take(5)
            ->get();

        $targetDate = $operation->date?->format('Y-m-d') ?? today()->format('Y-m-d');
        $availablePersonnel = Personnel::active()
            ->notOnVacationOn($targetDate)
            ->with('personnelType')
            ->orderBy('first_name')
            ->get();
        $availableVehicles = Vehicle::where('status', 1)->with('model')->orderBy('code')->get();

        return view('admin.operations.tracking', compact('operation', 'relatedIncidents', 'availablePersonnel', 'availableVehicles'));
    }

    /**
     * Actualiza contador de compactadas (+ o -) (Fila 5 / N° 8).
     */
    public function updateCompacted(Request $request, Operation $operation): JsonResponse|RedirectResponse
    {
        if (! $operation->isInProgress()) {
            return $this->rejectNotInProgress($request, $operation);
        }

        $delta = (int) $request->input('delta', 1);
        $newCount = max(0, $operation->compacted_count + $delta);
        $operation->update(['compacted_count' => $newCount]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'compacted_count' => $newCount,
            ]);
        }

        return back()->with('success', "Contador de compactadas actualizado: {$newCount}");
    }

    /**
     * Registra punto GPS emitido periódicamente desde campo (Fila 5 / N° 8).
     */
    public function sendGps(Request $request, Operation $operation): JsonResponse
    {
        if (! $operation->isInProgress()) {
            return response()->json([
                'success' => false,
                'message' => "La operación {$operation->code} no tiene un recorrido en curso.",
            ], 422);
        }

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'speed' => ['nullable', 'numeric'],
        ]);

        $point = OperationGpsPoint::create([
            'operation_id' => $operation->id,
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'speed' => $validated['speed'] ?? null,
            'recorded_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'point_id' => $point->id,
            'time' => $point->recorded_at->format('H:i:s'),
        ]);
    }

    /**
     * Finaliza la operación con confirmación (Fila 5 / N° 8).
     */
    public function finish(Request $request, Operation $operation): RedirectResponse
    {
        if (! $operation->isInProgress()) {
            return redirect()->route('admin.operations.show', $operation)
                ->with('error', "Solo se puede finalizar un recorrido en curso (estado actual: {$operation->status}).");
        }

        $operation->finish();

        return redirect()->route('admin.operations.show', $operation)
            ->with('success', "Operación {$operation->code} finalizada con éxito.");
    }

    /**
     * Sustituciones de personal o vehículo (Fila 11 / N° 7).
     */
    public function substitute(Request $request, Operation $operation): RedirectResponse
    {
        if (! $operation->acceptsSubstitutions()) {
            return back()->with('error', "No se pueden registrar sustituciones en una operación {$operation->status}.");
        }

        $validated = $request->validate([
            'type' => ['required', 'in:personal,vehiculo'],
            'outgoing_resource' => ['required', 'string', 'max:150'],
            'incoming_resource' => ['required', 'string', 'max:150'],
            'reason' => ['required', 'string', 'max:500'],
            'authorized_by' => ['nullable', 'string', 'max:150'],
        ], [
            'outgoing_resource.required' => 'Debe indicar el recurso saliente.',
            'incoming_resource.required' => 'Debe indicar el recurso entrante.',
            'reason.required' => 'Debe detallar el motivo de la sustitución.',
        ]);

        if ($validated['type'] === 'personal') {
            $outgoingCrew = OperationCrew::where('operation_id', $operation->id)
                ->where('person_name', $validated['outgoing_resource'])
                ->where('is_active', true)
                ->first();

            $roleToAssign = $request->input('role') ?: ($outgoingCrew?->role ?? 'Ayudante (Sustitución)');

            // Desactivar tripulante saliente
            OperationCrew::where('operation_id', $operation->id)
                ->where('person_name', $validated['outgoing_resource'])
                ->update(['is_active' => false]);

            $incomingPerson = null;
            if ($request->filled('incoming_personnel_id')) {
                $incomingPerson = Personnel::find($request->input('incoming_personnel_id'));
            }
            if (! $incomingPerson) {
                $cleanName = trim(explode('(', $validated['incoming_resource'])[0]);
                $incomingPerson = Personnel::whereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$cleanName}%"])->first();
            }

            // Crear nuevo tripulante activo con asistencia
            OperationCrew::create([
                'operation_id' => $operation->id,
                'personnel_id' => $incomingPerson?->id,
                'person_name' => $incomingPerson ? "{$incomingPerson->first_name} {$incomingPerson->last_name}" : $validated['incoming_resource'],
                'dni' => $incomingPerson?->dni,
                'role' => $roleToAssign,
                'attendance_status' => 'asistio',
                'is_active' => true,
                'notes' => 'Ingreso por sustitución: '.$validated['reason'],
            ]);
        } else {
            $incomingVehicle = null;
            if ($request->filled('incoming_vehicle_id')) {
                $incomingVehicle = Vehicle::find($request->input('incoming_vehicle_id'));
            }
            if (! $incomingVehicle) {
                $cleanCode = trim(explode('(', explode('-', $validated['incoming_resource'])[0])[0]);
                $incomingVehicle = Vehicle::where('code', $cleanCode)->orWhere('plate', $cleanCode)->first();
            }

            // Sustitución de vehículo (y deja disponible la unidad en la operación)
            $operation->update([
                'vehicle' => $validated['incoming_resource'],
                'vehicle_id' => $incomingVehicle?->id ?? $operation->vehicle_id,
                'vehicle_status' => 'disponible',
            ]);
        }

        // Registrar en bitácora de sustituciones
        $changeReasonId = $request->filled('change_reason_id') ? (int) $request->input('change_reason_id') : null;
        $opDateStr = $operation->date?->format('Y-m-d') ?? today()->format('Y-m-d');
        OperationSubstitution::create([
            'operation_id' => $operation->id,
            'change_reason_id' => $changeReasonId,
            'type' => $validated['type'],
            'previous_date' => $opDateStr,
            'new_date' => $opDateStr,
            'outgoing_resource' => $validated['outgoing_resource'],
            'incoming_resource' => $validated['incoming_resource'],
            'reason' => $validated['reason'],
            'description' => $validated['reason'],
            'authorized_by' => $validated['authorized_by'] ?? auth()->user()?->name ?? 'Supervisor de Operaciones',
            'substituted_at' => now(),
        ]);

        return back()->with('success', 'Sustitución registrada en bitácora correctamente.');
    }

    private function rejectNotInProgress(Request $request, Operation $operation): JsonResponse|RedirectResponse
    {
        $message = "La operación {$operation->code} no tiene un recorrido en curso.";

        if ($request->wantsJson()) {
            return response()->json(['success' => false, 'message' => $message], 422);
        }

        return back()->with('error', $message);
    }

    /**
     * Detalle de operación - Solo lectura (Fila 12 / N° 11).
     */
    public function show(Operation $operation): View
    {
        $operation->load(['crews', 'substitutions', 'gpsPoints', 'personnelGroup', 'shiftModel', 'zoneModel', 'vehicleModel']);

        $relatedIncidents = Incident::with('incidentType')
            ->where('operation_id', $operation->id)
            ->orWhere(function ($q) use ($operation) {
                $q->where('zone', $operation->zone)
                    ->whereDate('reported_at', $operation->date ?? today());
            })
            ->orWhere(function ($q) use ($operation) {
                $q->where('vehicle', $operation->vehicle)
                    ->whereDate('reported_at', $operation->date ?? today());
            })
            ->orderByDesc('reported_at')
            ->get();

        $zonePolygon = $operation->getZonePolygon();
        $gpsTrajectory = $operation->gpsPoints()->orderBy('recorded_at')->get();

        return view('admin.operations.show', compact('operation', 'relatedIncidents', 'zonePolygon', 'gpsTrajectory'));
    }

    /**
     * Historial de recorridos (indicación del docente): recorridos iniciados y finalizados con su
     * trayectoria GPS. Con ?operation={id} devuelve los puntos para ver el trazo en el mapa.
     */
    public function history(Request $request): View|JsonResponse
    {
        if ($request->filled('operation')) {
            $operation = Operation::with('gpsPoints')->findOrFail($request->integer('operation'));

            return response()->json([
                'code' => $operation->code,
                'zone' => $operation->zone,
                'status' => $operation->status,
                'polygon' => $operation->getZonePolygon() ?? [],
                'points' => $operation->gpsPoints->sortBy('recorded_at')->map(fn ($p) => [
                    (float) $p->latitude,
                    (float) $p->longitude,
                ])->values(),
                'detail_url' => route('admin.operations.show', $operation),
            ]);
        }

        if ($request->wantsJson() || $request->ajax()) {
            $query = Operation::with(['activeCrews', 'zoneModel', 'shiftModel', 'vehicleModel'])
                ->withCount('gpsPoints')
                ->whereIn('status', [Operation::STATUS_IN_PROGRESS, Operation::STATUS_FINISHED])
                ->orderByDesc('date')
                ->orderByDesc('real_start_time');

            if ($request->filled('start_date')) {
                $query->whereDate('date', '>=', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $query->whereDate('date', '<=', $request->end_date);
            }
            if ($request->filled('zone')) {
                $query->where('zone', $request->zone);
            }
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            $data = $query->get()->map(function (Operation $op) {
                $end = $op->real_end_time ?? ($op->isInProgress() ? now() : null);
                $duration = '—';
                if ($op->real_start_time && $end) {
                    $diff = $op->real_start_time->diff($end);
                    $duration = ($diff->days * 24 + $diff->h).' h '.sprintf('%02d', $diff->i).' min';
                }

                $statusBadge = $op->isInProgress()
                    ? '<span class="badge bg-info text-dark"><i class="bi bi-broadcast me-1"></i>En recorrido</span>'
                    : '<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Finalizado</span>';

                return [
                    'id' => $op->id,
                    'code' => $op->code,
                    'date' => $op->date?->format('d/m/Y'),
                    'date_sort' => $op->date?->format('Y-m-d'),
                    'zone' => $op->zone,
                    'shift' => $op->shiftModel?->name ?? explode(' (', (string) $op->shift)[0],
                    'vehicle' => $op->vehicleModel?->code ?? $op->vehicle,
                    'driver' => $op->driverCrew()?->person_name ?? '—',
                    'start' => $op->real_start_time?->format('H:i') ?? '—',
                    'end' => $op->real_end_time?->format('H:i') ?? ($op->isInProgress() ? 'En curso' : '—'),
                    'duration' => $duration,
                    'points' => $op->gps_points_count,
                    'compacted' => $op->compacted_count ?? 0,
                    'status' => $op->status,
                    'status_badge' => $statusBadge,
                    'actions' => '<div class="d-flex justify-content-end gap-1">'.
                        '<button type="button" class="btn btn-sm btn-outline-primary btn-route-map" data-id="'.$op->id.'" title="Ver trazo en el mapa"'.($op->gps_points_count ? '' : ' disabled').'>'.
                            '<i class="bi bi-geo-alt"></i>'.
                        '</button>'.
                        '<a href="'.route('admin.operations.show', $op).'" class="btn btn-sm btn-outline-secondary" title="Detalle de operación (planificado vs. ejecutado)">'.
                            '<i class="bi bi-file-earmark-bar-graph"></i>'.
                        '</a>'.
                    '</div>',
                ];
            });

            return response()->json(['data' => $data]);
        }

        $zones = Zone::active()->orderBy('name')->get();

        return view('admin.operations.history', compact('zones'));
    }

    /**
     * Monitoreo en tiempo real (Fila 6 / N° 5).
     */
    public function monitoring(Request $request): View
    {
        $query = Operation::with(['gpsPoints', 'activeCrews', 'zoneModel', 'shiftModel', 'vehicleModel']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            $query->where('status', Operation::STATUS_IN_PROGRESS);
        }

        if ($request->filled('shift')) {
            $query->where('shift', 'like', "%{$request->shift}%");
        }

        if ($request->filled('zone')) {
            $query->where('zone', 'like', "%{$request->zone}%");
        }

        if ($request->filled('vehicle')) {
            $query->where('vehicle', 'like', "%{$request->vehicle}%");
        }

        $activeOperations = $query->orderByDesc('real_start_time')->get();

        $availableShifts = Shift::where('status', 1)->orderBy('name')->get();
        $availableZones = Zone::active()->orderBy('name')->get();
        $availableVehicles = Vehicle::where('status', 1)->orderBy('code')->get();

        return view('admin.operations.monitoring', compact(
            'activeOperations',
            'availableShifts',
            'availableZones',
            'availableVehicles'
        ));
    }

    /**
     * Polling de posiciones GPS cada 10-15s (Fila 6 / N° 5).
     */
    public function gpsPolling(Request $request): JsonResponse
    {
        $query = Operation::with(['gpsPoints' => fn ($q) => $q->orderBy('recorded_at')]);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            $query->where('status', Operation::STATUS_IN_PROGRESS);
        }

        if ($request->filled('shift')) {
            $query->where('shift', 'like', "%{$request->shift}%");
        }

        if ($request->filled('zone')) {
            $query->where('zone', 'like', "%{$request->zone}%");
        }

        if ($request->filled('vehicle')) {
            $query->where('vehicle', 'like', "%{$request->vehicle}%");
        }

        $operations = $query->get()
            ->map(function ($op) {
                $lastGps = $op->gpsPoints->last();
                $minutesSinceSignal = $lastGps?->recorded_at ? (int) $lastGps->recorded_at->diffInMinutes(now()) : null;
                $trajectory = $op->gpsPoints->map(fn ($p) => [(float) $p->latitude, (float) $p->longitude])->values();

                $activeIncidentsCount = Incident::where(function ($q) use ($op) {
                    $q->where('operation_id', $op->id)
                        ->orWhere('zone', $op->zone)
                        ->orWhere('vehicle', $op->vehicle);
                })->whereIn('status', ['abierta', 'en_atencion'])->count();

                return [
                    'id' => $op->id,
                    'code' => $op->code,
                    'zone' => $op->zone,
                    'shift' => $op->shift,
                    'status' => $op->status,
                    'vehicle' => $op->vehicle,
                    'compacted_count' => $op->compacted_count,
                    'lat' => $lastGps?->latitude ?? -6.762200,
                    'lng' => $lastGps?->longitude ?? -79.841500,
                    'speed' => $lastGps?->speed ?? 0,
                    'trajectory' => $trajectory,
                    'active_incidents_count' => $activeIncidentsCount,
                    'minutes_since_signal' => $minutesSinceSignal,
                    'has_signal_warning' => $minutesSinceSignal !== null && $minutesSinceSignal >= 10,
                    'last_update' => $lastGps?->recorded_at?->diffForHumans() ?? 'Reciente',
                    'detail_url' => route('admin.operations.show', $op),
                ];
            });

        return response()->json([
            'timestamp' => now()->toIso8601String(),
            'operations' => $operations,
        ]);
    }
}
