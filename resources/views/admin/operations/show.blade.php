@extends('layouts.admin.crud')

@section('title', 'Detalle de Operación - ' . $operation->code)

@section('css')
    @parent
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
                                    {{ $operation->real_start_time->diffInHours($operation->real_end_time) }} hrs {{ $operation->real_start_time->diff($operation->real_end_time)->format('%I min') }}
                                @elseif ($operation->real_start_time)
                                    {{ $operation->real_start_time->diffInHours(now()) }} hrs {{ $operation->real_start_time->diff(now())->format('%I min') }} (transcurridos)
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
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-header bg-light py-2 border-bottom">
                <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-exclamation-triangle me-1"></i> Incidencias Registradas en esta Operación / Zona</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Código</th>
                                <th>Tipo</th>
                                <th>Urgencia</th>
                                <th>Estado</th>
                                <th>Descripción</th>
                                <th>Fecha y hora</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($relatedIncidents as $inc)
                                <tr>
                                    <td class="fw-bold text-primary">{{ $inc->code }}</td>
                                    <td>{{ $inc->incidentType?->name ?? 'General' }}</td>
                                    <td><span class="badge bg-warning text-dark">{{ ucfirst($inc->urgency) }}</span></td>
                                    <td><span class="badge bg-secondary">{{ ucfirst($inc->status) }}</span></td>
                                    <td>{{ Str::limit($inc->description, 60) }}</td>
                                    <td>{{ $inc->reported_at?->format('d/m/Y H:i') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-3">Sin incidencias registradas en esta zona o vehículo.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop
