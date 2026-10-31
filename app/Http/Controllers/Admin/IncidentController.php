<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\IncidentHistory;
use App\Models\IncidentType;
use App\Models\Operation;
use App\Models\Vehicle;
use App\Models\Zone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IncidentController extends Controller
{
    /**
     * Listado y totales de incidencias (Fila 8 / N° 9).
     */
    public function index(Request $request): View
    {
        $query = Incident::with(['incidentType', 'operation', 'user', 'histories.user']);

        // Filtros
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('zone', 'like', "%{$search}%")
                    ->orWhere('vehicle', 'like', "%{$search}%")
                    ->orWhereHas('incidentType', function ($tq) use ($search) {
                        $tq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('type_id')) {
            $query->where('incident_type_id', $request->type_id);
        }

        if ($request->filled('urgency')) {
            $query->where('urgency', $request->urgency);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('zone')) {
            $query->where('zone', 'like', "%{$request->zone}%");
        }

        if ($request->filled('vehicle')) {
            $query->where('vehicle', 'like', "%{$request->vehicle}%");
        }

        if ($request->filled('date_from')) {
            $query->whereDate('reported_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('reported_at', '<=', $request->date_to);
        }

        $incidents = $query->orderByDesc('reported_at')->get();

        // Totales para tarjetas y gráficos
        $totalCount = Incident::count();
        $openCount = Incident::where('status', 'abierta')->count();
        $inProgressCount = Incident::where('status', 'en_atencion')->count();
        $resolvedCount = Incident::where('status', 'resuelta')->count();
        $closedCount = Incident::where('status', 'cerrada')->count();

        // Totales por urgencia
        $urgencyStats = [
            'critica' => Incident::where('urgency', 'critica')->count(),
            'alta' => Incident::where('urgency', 'alta')->count(),
            'media' => Incident::where('urgency', 'media')->count(),
            'baja' => Incident::where('urgency', 'baja')->count(),
        ];

        // Tipos de incidencia activos para selects y conteo por tipo
        $incidentTypes = IncidentType::where('status', 'active')
            ->withCount('incidents')
            ->orderBy('name')
            ->get();

        // Zonas y vehículos disponibles (catálogos del equipo + registrados en incidencias)
        $catalogZones = Zone::active()->orderBy('name')->pluck('name');
        $incidentZones = Incident::whereNotNull('zone')->where('zone', '!=', '')->distinct()->pluck('zone');
        $zones = $catalogZones->concat($incidentZones)->unique()->values();

        $catalogVehicles = Vehicle::where('status', 1)->orderBy('code')->get()->toBase()->map(fn ($v) => "{$v->code} - {$v->plate}");
        $incidentVehicles = Incident::whereNotNull('vehicle')->where('vehicle', '!=', '')->distinct()->pluck('vehicle');
        $vehicles = $catalogVehicles->concat($incidentVehicles)->unique()->values();

        $activeOperations = Operation::whereIn('status', [Operation::STATUS_IN_PROGRESS, Operation::STATUS_SCHEDULED, Operation::STATUS_RESCHEDULED])
            ->orderByDesc('date')
            ->take(20)
            ->get();

        return view('admin.incidents.index', compact(
            'incidents',
            'totalCount',
            'openCount',
            'inProgressCount',
            'resolvedCount',
            'closedCount',
            'urgencyStats',
            'incidentTypes',
            'zones',
            'vehicles',
            'activeOperations'
        ));
    }

    /**
     * Formulario móvil rápido para registrar incidencia desde campo (Fila 13 / N° 12).
     */
    public function create(Request $request): View
    {
        $incidentTypes = IncidentType::where('status', 'active')->orderBy('name')->get();
        $zones = Zone::active()->orderBy('name')->get();
        $vehicles = Vehicle::where('status', 1)->orderBy('code')->get();

        $activeOperation = null;
        if ($request->filled('operation_id')) {
            $activeOperation = Operation::find($request->operation_id);
        }
        if (! $activeOperation) {
            $activeOperation = Operation::where('status', Operation::STATUS_IN_PROGRESS)->latest('real_start_time')->first();
        }

        $activeOperations = Operation::whereIn('status', [Operation::STATUS_IN_PROGRESS, Operation::STATUS_SCHEDULED, Operation::STATUS_RESCHEDULED])
            ->orderByDesc('date')
            ->take(15)
            ->get();

        return view('admin.incidents.create', compact('incidentTypes', 'zones', 'vehicles', 'activeOperation', 'activeOperations'));
    }

    /**
     * Registra una nueva incidencia.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'incident_type_id' => ['required', 'exists:incident_types,id'],
            'operation_id' => ['nullable', 'exists:operations,id'],
            'urgency' => ['required', 'in:baja,media,alta,critica'],
            'description' => ['required', 'string', 'max:2000'],
            'zone' => ['nullable', 'string', 'max:100'],
            'vehicle' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'photo' => ['nullable', 'image', 'max:5120'], // Máx 5MB
        ], [
            'incident_type_id.required' => 'Debe seleccionar un tipo de incidencia.',
            'urgency.required' => 'La urgencia es obligatoria.',
            'description.required' => 'La descripción es obligatoria.',
            'photo.image' => 'El archivo adjunto debe ser una imagen válida.',
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('incidents', 'public');
        }

        $operation = ! empty($validated['operation_id']) ? Operation::find($validated['operation_id']) : null;
        $zoneText = $validated['zone'] ?? $operation?->zone;
        $vehicleText = $validated['vehicle'] ?? $operation?->vehicle;

        $zoneModel = $operation?->zoneModel ?? ($zoneText ? Zone::where('name', $zoneText)->first() : null);
        $vehicleModel = $operation?->vehicleModel ?? ($vehicleText ? Vehicle::where('code', trim(explode('-', explode('(', $vehicleText)[0])[0]))->first() : null);

        $incident = Incident::create([
            'incident_type_id' => $validated['incident_type_id'],
            'operation_id' => $operation?->id,
            'user_id' => auth()->id(),
            'urgency' => $validated['urgency'],
            'status' => 'abierta',
            'zone' => $zoneText,
            'zone_id' => $zoneModel?->id,
            'vehicle' => $vehicleText,
            'vehicle_id' => $vehicleModel?->id,
            'description' => $validated['description'],
            'photo_path' => $photoPath,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'reported_at' => now(),
        ]);

        // Registrar trazabilidad inicial
        IncidentHistory::create([
            'incident_id' => $incident->id,
            'user_id' => auth()->id(),
            'from_status' => null,
            'to_status' => 'abierta',
            'comment' => 'Incidencia reportada desde campo.',
        ]);

        if ($request->boolean('from_tracking') && $operation && $operation->isInProgress()) {
            return redirect()->route('admin.operations.tracking', $operation)
                ->with('success', "Incidencia {$incident->code} registrada en la operación {$operation->code}.");
        }

        return redirect()->route('admin.incidents.index')->with('success', "Incidencia {$incident->code} registrada con éxito.");
    }

    /**
     * Muestra el detalle de una incidencia con su trazabilidad (Fila 7 / N° 10).
     */
    public function show(Incident $incident, Request $request): View|JsonResponse
    {
        $incident->load(['incidentType', 'operation', 'user', 'histories.user']);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'id' => $incident->id,
                'code' => $incident->code,
                'operation_code' => $incident->operation?->code,
                'incident' => $incident,
                'operation_url' => $incident->operation ? route('admin.operations.show', $incident->operation) : null,
                // La foto se guarda en el disco "public" (ver store), no en el disco por defecto.
                'photo_url' => $incident->photo_path ? Storage::disk('public')->url($incident->photo_path) : null,
                'histories' => $incident->histories->map(fn ($h) => [
                    'date' => $h->created_at?->format('d/m/Y H:i') ?? '-',
                    'from' => $h->from_status ? ucfirst(str_replace('_', ' ', $h->from_status)) : 'Inicio',
                    'to' => ucfirst(str_replace('_', ' ', $h->to_status)),
                    'comment' => $h->comment ?? '-',
                    'user' => $h->user?->name ?? 'Sistema',
                ]),
            ]);
        }

        return view('admin.incidents.show', compact('incident'));
    }

    /**
     * Actualiza el estado de atención de la incidencia con trazabilidad (Fila 7 / N° 10).
     */
    public function updateStatus(Request $request, Incident $incident): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:abierta,en_atencion,resuelta,cerrada'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $oldStatus = $incident->status;
        $newStatus = $validated['status'];

        $updateData = ['status' => $newStatus];

        if ($newStatus === 'resuelta' && ! $incident->resolved_at) {
            $updateData['resolved_at'] = now();
        } elseif ($newStatus === 'cerrada' && ! $incident->closed_at) {
            $updateData['closed_at'] = now();
        }

        if ($request->filled('comment')) {
            $updateData['resolution_notes'] = $request->comment;
        }

        $incident->update($updateData);

        // Guardar trazabilidad del cambio
        IncidentHistory::create([
            'incident_id' => $incident->id,
            'user_id' => auth()->id(),
            'from_status' => $oldStatus,
            'to_status' => $newStatus,
            'comment' => $request->comment ?: 'Cambio de estado a '.ucfirst(str_replace('_', ' ', $newStatus)),
        ]);

        if ($request->boolean('from_show')) {
            return redirect()->route('admin.incidents.show', $incident)
                ->with('success', "Estado de la incidencia {$incident->code} actualizado a ".ucfirst(str_replace('_', ' ', $newStatus)).'.');
        }

        return redirect()->route('admin.incidents.index')->with('success', "Estado de la incidencia {$incident->code} actualizado a ".ucfirst(str_replace('_', ' ', $newStatus)).'.');
    }

    /**
     * Exporta el listado actual de incidencias a formato CSV para Excel (respetando filtros).
     */
    public function export(Request $request): StreamedResponse
    {
        $query = Incident::with(['incidentType', 'operation', 'user']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('zone', 'like', "%{$search}%")
                    ->orWhere('vehicle', 'like', "%{$search}%");
            });
        }
        if ($request->filled('type_id')) {
            $query->where('incident_type_id', $request->type_id);
        }
        if ($request->filled('urgency')) {
            $query->where('urgency', $request->urgency);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('zone')) {
            $query->where('zone', 'like', "%{$request->zone}%");
        }
        if ($request->filled('vehicle')) {
            $query->where('vehicle', 'like', "%{$request->vehicle}%");
        }
        if ($request->filled('date_from')) {
            $query->whereDate('reported_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('reported_at', '<=', $request->date_to);
        }

        $incidents = $query->orderByDesc('reported_at')->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="incidencias_'.date('Ymd_His').'.csv"',
        ];

        $callback = function () use ($incidents) {
            $output = fopen('php://output', 'w');
            // BOM UTF-8 para apertura correcta en Excel
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

            // Encabezados
            fputcsv($output, ['Código', 'Fecha y hora', 'Tipo de incidencia', 'Urgencia', 'Zona', 'Vehículo', 'Operación', 'Estado', 'Reportado por', 'Descripción']);

            foreach ($incidents as $inc) {
                fputcsv($output, [
                    $inc->code,
                    $inc->reported_at?->format('d/m/Y H:i') ?? '',
                    $inc->incidentType?->name ?? 'Sin tipo',
                    ucfirst($inc->urgency),
                    $inc->zone ?? 'No especificada',
                    $inc->vehicle ?? 'No especificado',
                    $inc->operation?->code ?? 'Sin operación',
                    ucfirst(str_replace('_', ' ', $inc->status)),
                    $inc->user?->name ?? 'Operador de campo',
                    $inc->description,
                ]);
            }

            fclose($output);
        };

        return response()->stream($callback, 200, $headers);
    }
}
