@extends('layouts.admin.crud')

@section('title', 'Detalle de Operación - ' . $operation->code)

@section('css')
    @parent
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <style>
        .op-detail-card {
            background: var(--crud-surface) !important;
            border: 1px solid var(--crud-border) !important;
            border-radius: 0.5rem;
            color: var(--crud-text);
        }
        .op-detail-card .card-header {
            background: var(--crud-thead-bg) !important;
            border-bottom: 1px solid var(--crud-border) !important;
            color: var(--crud-thead-text) !important;
        }
        .op-detail-card .table {
            --bs-table-bg: var(--crud-surface);
            --bs-table-color: var(--crud-text);
            --bs-table-border-color: var(--crud-border);
        }
        .op-detail-card thead th {
            background-color: var(--crud-thead-bg) !important;
            color: var(--crud-thead-text) !important;
            border-color: var(--crud-border) !important;
        }
        .op-detail-card tbody td {
            color: var(--crud-text);
            border-color: var(--crud-border);
        }
    </style>
@stop

@section('crud-content')
    <div class="container-fluid px-4 py-3">
        {{-- Encabezado con estado y navegación --}}
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h3 class="fw-bold mb-0" style="color: var(--crud-text-strong);">Operación {{ $operation->code }}</h3>
                    <span class="badge bg-primary-subtle text-primary fs-6 px-3 py-1 rounded-pill">
                        {{ str_replace('_', ' ', $operation->status) }}
                    </span>
                </div>
                <small class="text-muted">Consulta de solo lectura: Comparativa planificado vs. ejecutado y trazabilidad completa</small>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.operations.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Volver al listado
                </a>
                @if ($operation->status === 'EN_RECORRIDO')
                    <a href="{{ route('admin.operations.tracking', $operation) }}" class="btn btn-primary">
                        <i class="bi bi-geo-alt"></i> Recorrido en vivo
                    </a>
                @endif
            </div>
        </div>

        {{-- Comparativa Planificado vs Ejecutado (Lado a Lado según SCRUM) --}}
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="card h-100 op-detail-card shadow-sm">
                    <div class="card-header py-2">
                        <h6 class="mb-0 fw-bold">
                            <i class="bi bi-calendar-event me-1"></i> 1. Lo Planificado (Programación Original)
                        </h6>
                    </div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            <dt class="col-sm-4 text-muted small">Fecha:</dt>
                            <dd class="col-sm-8 fw-semibold">{{ $operation->date->format('d/m/Y') }}</dd>

                            <dt class="col-sm-4 text-muted small">Turno:</dt>
                            <dd class="col-sm-8">{{ $operation->shift }}</dd>

                            <dt class="col-sm-4 text-muted small">Zona / Sector:</dt>
                            <dd class="col-sm-8 fw-semibold text-primary">{{ $operation->zone }}</dd>

                            <dt class="col-sm-4 text-muted small">Recorrido asignado:</dt>
                            <dd class="col-sm-8">{{ $operation->route_name }}</dd>

                            <dt class="col-sm-4 text-muted small">Horario previsto:</dt>
                            <dd class="col-sm-8">{{ $operation->scheduled_start_time ?? '--:--' }} a {{ $operation->scheduled_end_time ?? '--:--' }}</dd>

                            <dt class="col-sm-4 text-muted small">Vehículo planificado:</dt>
                            <dd class="col-sm-8">{{ $operation->vehicle }}</dd>
                        </dl>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card h-100 op-detail-card shadow-sm">
                    <div class="card-header py-2">
                        <h6 class="mb-0 fw-bold" style="color: var(--crud-focus);">
                            <i class="bi bi-check2-all me-1"></i> 2. Lo Ejecutado Realmente (En Campo)
                        </h6>
                    </div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            <dt class="col-sm-4 text-muted small">Estado actual:</dt>
                            <dd class="col-sm-8 fw-bold">{{ str_replace('_', ' ', $operation->status) }}</dd>

                            <dt class="col-sm-4 text-muted small">Inicio real:</dt>
                            <dd class="col-sm-8">{{ $operation->real_start_time?->format('d/m/Y H:i') ?? 'Pendiente de inicio' }}</dd>

                            <dt class="col-sm-4 text-muted small">Fin real:</dt>
                            <dd class="col-sm-8">{{ $operation->real_end_time?->format('d/m/Y H:i') ?? ($operation->status === 'EN_RECORRIDO' ? 'En ejecución activa' : '--:--') }}</dd>

                            <dt class="col-sm-4 text-muted small">Duración real:</dt>
                            <dd class="col-sm-8">
                                @if ($operation->real_start_time && $operation->real_end_time)
                                    @php($elapsed = $operation->real_start_time->diff($operation->real_end_time))
                                    {{ $elapsed->days * 24 + $elapsed->h }} h {{ sprintf('%02d', $elapsed->i) }} min
                                @elseif ($operation->real_start_time)
                                    @php($elapsed = $operation->real_start_time->diff(now()))
                                    {{ $elapsed->days * 24 + $elapsed->h }} h {{ sprintf('%02d', $elapsed->i) }} min (transcurridos)
                                @else
                                    --
                                @endif
                            </dd>

                            <dt class="col-sm-4 text-muted small">Compactadas:</dt>
                            <dd class="col-sm-8 fw-bold text-success fs-6">{{ $operation->compacted_count }} ciclos</dd>

                            <dt class="col-sm-4 text-muted small">Puntos GPS registrados:</dt>
                            <dd class="col-sm-8">{{ $operation->gpsPoints->count() }} coordenadas satelitales</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        {{-- Mapa de Ruta Realizada y Polígono de Zona (Fila 12 / N° 11) --}}
        <div class="card op-detail-card shadow-sm mb-4">
            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold">
                    <i class="bi bi-map me-1"></i> 3. Trazabilidad Geográfica: Polígono de Zona y Trayectoria GPS
                </h6>
                <span class="badge bg-primary-subtle text-primary">{{ $operation->zone }}</span>
            </div>
            <div class="card-body p-0">
                <div id="operation-detail-map" style="height: 380px; width: 100%;"></div>
            </div>
            <div class="card-footer py-2 small d-flex flex-wrap gap-3" style="background: var(--crud-surface-muted);">
                <span><i class="bi bi-square-fill text-primary me-1"></i> Polígono de Zona</span>
                <span><i class="bi bi-dash-lg text-danger fw-bold me-1"></i> Trayectoria GPS Realizada</span>
                <span><i class="bi bi-geo-alt-fill text-success me-1"></i> Inicio</span>
                <span><i class="bi bi-truck text-primary me-1"></i> Última Posición</span>
            </div>
        </div>

        {{-- Tripulación y Bitácora de Sustituciones --}}
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="card h-100 op-detail-card shadow-sm">
                    <div class="card-header py-2">
                        <h6 class="mb-0 fw-bold" style="color: var(--crud-text-strong);"><i class="bi bi-people me-1"></i> Tripulación Asignada</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 small">
                                <thead>
                                    <tr>
                                        <th>Rol</th>
                                        <th>Nombre</th>
                                        <th>DNI</th>
                                        <th>Asistencia</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($operation->crews as $crew)
                                        <tr class="{{ !$crew->is_active ? 'text-decoration-line-through text-muted' : '' }}">
                                            <td class="fw-semibold">{{ $crew->role }}</td>
                                            <td>
                                                {{ $crew->person_name }}
                                                @if (!$crew->is_active)
                                                    <span class="badge bg-secondary-subtle text-secondary small">Sustituido</span>
                                                @endif
                                            </td>
                                            <td>{{ $crew->dni ?? '-' }}</td>
                                            <td>
                                                <span class="badge bg-{{ $crew->attendance_status === 'asistio' ? 'success' : 'danger' }}-subtle text-{{ $crew->attendance_status === 'asistio' ? 'success' : 'danger' }}">
                                                    {{ ucfirst($crew->attendance_status) }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center text-muted">Sin tripulantes registrados</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card h-100 op-detail-card shadow-sm">
                    <div class="card-header py-2">
                        <h6 class="mb-0 fw-bold" style="color: var(--crud-text-strong);"><i class="bi bi-arrow-left-right me-1"></i> Historial de Sustituciones</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>Tipo</th>
                                        <th>Saliente / Entrante</th>
                                        <th>Motivo</th>
                                        <th>Fecha / Hora</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($operation->substitutions as $sub)
                                        <tr>
                                            <td>
                                                <span class="badge bg-warning-subtle text-warning border px-2">
                                                    {{ ucfirst($sub->type) }}
                                                </span>
                                            </td>
                                            <td>
                                                <div><span class="text-danger small">Saliente:</span> {{ $sub->outgoing_resource }}</div>
                                                <div><span class="text-success small">Entrante:</span> {{ $sub->incoming_resource }}</div>
                                            </td>
                                            <td>{{ $sub->reason }}</td>
                                            <td>{{ $sub->substituted_at?->format('d/m H:i') ?? '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center text-muted py-3">No hubo sustituciones en esta operación.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Incidencias Relacionadas --}}
        <div class="card op-detail-card shadow-sm rounded-3 mb-3">
            <div class="card-header py-2">
                <h6 class="mb-0 fw-bold" style="color: var(--crud-text-strong);"><i class="bi bi-exclamation-triangle me-1"></i> Incidencias Registradas en esta Operación / Zona</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 small">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Tipo</th>
                                <th>Urgencia</th>
                                <th>Estado</th>
                                <th>Descripción</th>
                                <th>Fecha y hora</th>
                                <th class="text-end">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($relatedIncidents as $inc)
                                <tr>
                                    <td class="fw-bold">
                                        <a href="{{ route('admin.incidents.show', $inc) }}" class="text-primary text-decoration-none">
                                            {{ $inc->code }}
                                        </a>
                                    </td>
                                    <td>{{ $inc->incidentType?->name ?? 'General' }}</td>
                                    <td><span class="badge bg-warning text-dark">{{ ucfirst($inc->urgency) }}</span></td>
                                    <td><span class="badge bg-secondary">{{ ucfirst(str_replace('_', ' ', $inc->status)) }}</span></td>
                                    <td>{{ Str::limit($inc->description, 60) }}</td>
                                    <td>{{ $inc->reported_at?->format('d/m/Y H:i') }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.incidents.show', $inc) }}" class="btn btn-xs btn-outline-primary py-0 px-2" title="Ver incidencia">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-3">Sin incidencias registradas en esta zona o vehículo.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop

@push('js')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        window._AdminLTE_Ready(() => {
            const mapContainer = document.getElementById('operation-detail-map');
            if (!mapContainer) return;

            const map = L.map('operation-detail-map').setView([-6.7622, -79.8415], 14);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            const polygonData = @json($zonePolygon ?? []);
            const trajectoryPoints = @json($gpsTrajectory->map(fn($p) => [(float)$p->latitude, (float)$p->longitude])->values());
            const boundsGroup = [];

            // 1. Dibujar Polígono de la Zona (Fabiana)
            if (Array.isArray(polygonData) && polygonData.length >= 3) {
                const zoneLayer = L.polygon(polygonData, {
                    color: '#012549',
                    fillColor: '#3b82f6',
                    fillOpacity: 0.18,
                    weight: 2
                }).addTo(map);
                zoneLayer.bindTooltip("Zona: {{ $operation->zone }}", { sticky: true });
                boundsGroup.push(zoneLayer);
            }

            // 2. Dibujar Trayectoria GPS (recorrido real)
            if (Array.isArray(trajectoryPoints) && trajectoryPoints.length > 0) {
                if (trajectoryPoints.length > 1) {
                    const routeLayer = L.polyline(trajectoryPoints, {
                        color: '#dc3545',
                        weight: 4,
                        opacity: 0.9,
                        dashArray: '6, 6'
                    }).addTo(map);
                    boundsGroup.push(routeLayer);
                }

                // Marcador de Inicio
                const startPoint = trajectoryPoints[0];
                const startIcon = L.divIcon({
                    html: '<div style="background:#28a745;color:#fff;width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 6px rgba(0,0,0,0.3);border:2px solid #fff;"><i class="bi bi-play-fill"></i></div>',
                    iconSize: [28, 28],
                    iconAnchor: [14, 14]
                });
                L.marker(startPoint, { icon: startIcon }).addTo(map).bindPopup('<strong>Inicio de Recorrido</strong>');

                // Marcador de Fin o Última Posición
                if (trajectoryPoints.length > 1) {
                    const lastPoint = trajectoryPoints[trajectoryPoints.length - 1];
                    const truckIcon = L.divIcon({
                        html: '<div style="background:#012549;color:#fff;width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 8px rgba(0,0,0,0.3);border:2px solid #fff;"><i class="bi bi-truck" style="font-size:14px;"></i></div>',
                        iconSize: [32, 32],
                        iconAnchor: [16, 16]
                    });
                    L.marker(lastPoint, { icon: truckIcon }).addTo(map).bindPopup('<strong>Posición Actual / Final</strong><br>{{ $operation->vehicle }}');
                }
            }

            if (boundsGroup.length > 0) {
                const group = L.featureGroup(boundsGroup);
                map.fitBounds(group.getBounds(), { padding: [30, 30] });
            }
        });
    </script>
@endpush
