<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\IncidentHistory;
use App\Models\IncidentType;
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
        $query = Incident::with(['incidentType', 'user', 'histories']);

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

        // Tipos de incidencia activos para selects
        $incidentTypes = IncidentType::where('status', 'active')->orderBy('name')->get();

        // Zonas y vehículos únicos para filtros
        $zones = Incident::whereNotNull('zone')->distinct()->pluck('zone');
        $vehicles = Incident::whereNotNull('vehicle')->distinct()->pluck('vehicle');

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
            'vehicles'
        ));
    }

    /**
     * Formulario móvil rápido para registrar incidencia desde campo (Fila 13 / N° 12).
     */
    public function create(): View
    {
        $incidentTypes = IncidentType::where('status', 'active')->orderBy('name')->get();
        $zones = Zone::active()->orderBy('name')->get();
        $vehicles = Vehicle::where('status', 1)->orderBy('code')->get();

        return view('admin.incidents.create', compact('incidentTypes', 'zones', 'vehicles'));
    }

    /**
     * Registra una nueva incidencia.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'incident_type_id' => ['required', 'exists:incident_types,id'],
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

        $incident = Incident::create([
            'incident_type_id' => $validated['incident_type_id'],
            'user_id' => auth()->id(),
            'urgency' => $validated['urgency'],
            'status' => 'abierta',
            'zone' => $validated['zone'] ?? null,
            'vehicle' => $validated['vehicle'] ?? null,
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

        return redirect()->route('admin.incidents.index')->with('success', "Incidencia {$incident->code} registrada con éxito.");
    }

    /**
     * Muestra el detalle de una incidencia con su trazabilidad (Fila 7 / N° 10).
     */
    public function show(Incident $incident, Request $request): View|JsonResponse
    {
        $incident->load(['incidentType', 'user', 'histories.user']);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'incident' => $incident,
                // La foto se guarda en el disco "public" (ver store), no en el disco por defecto.
                'photo_url' => $incident->photo_path ? Storage::disk('public')->url($incident->photo_path) : null,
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

        return redirect()->route('admin.incidents.index')->with('success', "Estado de la incidencia {$incident->code} actualizado a ".ucfirst(str_replace('_', ' ', $newStatus)).'.');
    }

    /**
     * Exporta el listado actual de incidencias a formato CSV para Excel.
     */
    public function export(Request $request): StreamedResponse
    {
        $incidents = Incident::with(['incidentType'])->orderByDesc('reported_at')->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="incidencias_'.date('Ymd_His').'.csv"',
        ];

        $callback = function () use ($incidents) {
            $output = fopen('php://output', 'w');
            // BOM UTF-8 para apertura correcta en Excel
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

            // Encabezados
            fputcsv($output, ['Código', 'Fecha y hora', 'Tipo de incidencia', 'Urgencia', 'Zona', 'Vehículo', 'Estado', 'Descripción']);

            foreach ($incidents as $inc) {
                fputcsv($output, [
                    $inc->code,
                    $inc->reported_at?->format('d/m/Y H:i') ?? '',
                    $inc->incidentType?->name ?? 'Sin tipo',
                    ucfirst($inc->urgency),
                    $inc->zone ?? 'No especificada',
                    $inc->vehicle ?? 'No especificado',
                    ucfirst(str_replace('_', ' ', $inc->status)),
                    $inc->description,
                ]);
            }

            fclose($output);
        };

        return response()->stream($callback, 200, $headers);
    }
}
