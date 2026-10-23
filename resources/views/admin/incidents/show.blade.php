@extends('layouts.admin.crud')

@php
    $statusLabel = fn (?string $status) => $status ? ucfirst(str_replace('_', ' ', $status)) : '—';
@endphp

@section('title', 'Detalle de Incidencia - ' . $incident->code)

@section('css')
    @parent
    <style>
        .inc-detail-card {
            background: var(--crud-surface) !important;
            border: 1px solid var(--crud-border) !important;
            border-radius: 0.5rem;
            color: var(--crud-text);
        }
        .inc-detail-card .card-header {
            background: var(--crud-thead-bg) !important;
            border-bottom: 1px solid var(--crud-border) !important;
            color: var(--crud-thead-text) !important;
        }
        .inc-detail-card .table {
            --bs-table-bg: var(--crud-surface);
            --bs-table-color: var(--crud-text);
            --bs-table-border-color: var(--crud-border);
        }
        .inc-detail-card thead th {
            background-color: var(--crud-thead-bg) !important;
            color: var(--crud-thead-text) !important;
            border-color: var(--crud-border) !important;
        }
        .inc-detail-card tbody td {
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
                    <h3 class="fw-bold mb-0" style="color: var(--crud-text-strong);">Incidencia {{ $incident->code }}</h3>
                    <span class="badge bg-primary-subtle text-primary fs-6 px-3 py-1 rounded-pill">
                        {{ $statusLabel($incident->status) }}
                    </span>
                </div>
                <small class="text-muted">Consulta de solo lectura: datos reportados y trazabilidad de la atención</small>
            </div>
            <a href="{{ route('admin.incidents.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Volver al listado
            </a>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="card h-100 inc-detail-card shadow-sm">
                    <div class="card-header py-2">
                        <h6 class="mb-0 fw-bold"><i class="bi bi-exclamation-triangle me-1"></i> Datos reportados</h6>
                    </div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            <dt class="col-sm-4 text-muted small">Tipo:</dt>
                            <dd class="col-sm-8 fw-semibold">{{ $incident->incidentType?->name ?? 'Sin tipo' }}</dd>

                            <dt class="col-sm-4 text-muted small">Urgencia:</dt>
                            <dd class="col-sm-8">{{ ucfirst($incident->urgency) }}</dd>

                            <dt class="col-sm-4 text-muted small">Fecha y hora:</dt>
                            <dd class="col-sm-8">{{ $incident->reported_at?->format('d/m/Y H:i') ?? '—' }}</dd>

                            <dt class="col-sm-4 text-muted small">Reportado por:</dt>
                            <dd class="col-sm-8">{{ $incident->user?->name ?? '—' }}</dd>

                            <dt class="col-sm-4 text-muted small">Zona / Sector:</dt>
                            <dd class="col-sm-8">{{ $incident->zone ?? 'No especificada' }}</dd>

                            <dt class="col-sm-4 text-muted small">Vehículo:</dt>
                            <dd class="col-sm-8">{{ $incident->vehicle ?? 'No especificado' }}</dd>

                            <dt class="col-sm-4 text-muted small">Ubicación GPS:</dt>
                            <dd class="col-sm-8">
                                @if ($incident->latitude !== null && $incident->longitude !== null)
                                    {{ $incident->latitude }}, {{ $incident->longitude }}
                                @else
                                    No registrada
                                @endif
                            </dd>
                        </dl>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card h-100 inc-detail-card shadow-sm">
                    <div class="card-header py-2">
                        <h6 class="mb-0 fw-bold" style="color: var(--crud-focus);"><i class="bi bi-check2-all me-1"></i> Atención</h6>
                    </div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            <dt class="col-sm-4 text-muted small">Estado actual:</dt>
                            <dd class="col-sm-8 fw-bold">{{ $statusLabel($incident->status) }}</dd>

                            <dt class="col-sm-4 text-muted small">Resuelta:</dt>
                            <dd class="col-sm-8">{{ $incident->resolved_at?->format('d/m/Y H:i') ?? '—' }}</dd>

                            <dt class="col-sm-4 text-muted small">Cerrada:</dt>
                            <dd class="col-sm-8">{{ $incident->closed_at?->format('d/m/Y H:i') ?? '—' }}</dd>

                            <dt class="col-sm-4 text-muted small">Notas de resolución:</dt>
                            <dd class="col-sm-8">{{ $incident->resolution_notes ?? '—' }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <div class="card inc-detail-card shadow-sm mb-4">
            <div class="card-header py-2">
                <h6 class="mb-0 fw-bold"><i class="bi bi-chat-left-text me-1"></i> Descripción reportada</h6>
            </div>
            <div class="card-body">
                <p class="mb-0">{{ $incident->description }}</p>

                @if ($incident->photo_path)
                    <div class="text-center mt-3">
                        <img src="{{ asset('storage/' . $incident->photo_path) }}" class="img-fluid rounded crud-logo-thumb"
                            style="max-height: 300px;" alt="Fotografía de evidencia de {{ $incident->code }}"
                            data-zoom-title="{{ $incident->code }}">
                    </div>
                @endif
            </div>
        </div>

        {{-- Trazabilidad de los cambios de estado (Fila 7 / N° 10) --}}
        <div class="card inc-detail-card shadow-sm mb-3">
            <div class="card-header py-2">
                <h6 class="mb-0 fw-bold"><i class="bi bi-clock-history me-1"></i> Trazabilidad</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Fecha / Hora</th>
                                <th>Cambio de estado</th>
                                <th>Comentario</th>
                                <th>Usuario</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($incident->histories as $history)
                                <tr>
                                    <td>{{ $history->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                    <td>{{ $statusLabel($history->from_status) }} → {{ $statusLabel($history->to_status) }}</td>
                                    <td>{{ $history->comment ?? '-' }}</td>
                                    <td>{{ $history->user?->name ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">Sin cambios de estado registrados.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop
