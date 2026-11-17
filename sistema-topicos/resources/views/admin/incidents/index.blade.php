@extends('layouts.admin.crud')

@section('title', 'Gestión de Incidencias - Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)
@section('plugins.Chartjs', true)

@section('css')
    @parent
    <style>
        .stats-card-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
            margin: 0 2.5rem 1.25rem;
        }

        .stat-card {
            background: var(--crud-surface);
            border: 1px solid var(--crud-border);
            border-radius: 0.5rem;
            padding: 1.1rem 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
        }

        .stat-card:hover {
            transform: translateY(-2px);
            border-color: var(--crud-focus);
            box-shadow: var(--crud-shadow);
        }

        .stat-card-title {
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: var(--crud-text-muted);
            margin-bottom: 0.25rem;
        }

        .stat-card-value {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--crud-text-strong);
            line-height: 1;
        }

        .stat-card-icon {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
        }

        .stat-icon-total { background: var(--crud-thead-bg); color: var(--crud-text-strong); }
        .stat-icon-abierta { background: rgba(255, 193, 7, 0.15); color: #ffc107; }
        .stat-icon-atencion { background: rgba(13, 110, 253, 0.15); color: #6ea8fe; }
        .stat-icon-resuelta { background: var(--crud-status-active-bg); color: var(--crud-status-active-text); }
        .stat-icon-critica { background: var(--crud-status-inactive-bg); color: var(--crud-status-inactive-text); }

        .chart-panel-card {
            background: var(--crud-surface);
            border: 1px solid var(--crud-border);
            border-radius: 0.5rem;
            padding: 1.25rem;
            margin: 0 2.5rem 1.25rem;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
            color: var(--crud-text);
        }

        .badge-urgency-critica { background-color: #dc3545; color: #fff; }
        .badge-urgency-alta { background-color: #fd7e14; color: #fff; }
        .badge-urgency-media { background-color: rgba(255, 193, 7, 0.2); color: #ffc107; border: 1px solid rgba(255, 193, 7, 0.3); }
        .badge-urgency-baja { background-color: var(--crud-surface-muted); color: var(--crud-text-muted); border: 1px solid var(--crud-border); }

        .badge-status-abierta { background-color: rgba(255, 193, 7, 0.15); color: #ffc107; border: 1px solid rgba(255, 193, 7, 0.3); }
        .badge-status-en_atencion { background-color: rgba(13, 110, 253, 0.15); color: #6ea8fe; border: 1px solid rgba(13, 110, 253, 0.3); }
        .badge-status-resuelta { background-color: var(--crud-status-active-bg); color: var(--crud-status-active-text); border: 1px solid rgba(40, 167, 69, 0.2); }
        .badge-status-cerrada { background-color: var(--crud-surface-muted); color: var(--crud-text-muted); border: 1px solid var(--crud-border); }

        @media (max-width: 767.98px) {
            .stats-card-container, .chart-panel-card {
                margin-left: 1rem;
                margin-right: 1rem;
            }
        }
    </style>
@stop

@section('crud-content')
    <x-admin.crud-header
        title="Incidencias - Listado y totales"
        description="Supervisión, filtrado y atención de incidencias operativas registradas en campo"
        button-text="Registrar incidencia"
        button-target="#incident-register-modal"
    />

    {{-- Tarjetas de totales según SCRUM (Totales por tipo, urgencia y estado) --}}
    <div class="stats-card-container">
        <div class="stat-card">
            <div>
                <div class="stat-card-title">Total Incidencias</div>
                <div class="stat-card-value">{{ $totalCount }}</div>
            </div>
            <div class="stat-card-icon stat-icon-total">
                <i class="bi bi-journal-text"></i>
            </div>
        </div>

        <div class="stat-card">
            <div>
                <div class="stat-card-title">Abiertas</div>
                <div class="stat-card-value">{{ $openCount }}</div>
            </div>
            <div class="stat-card-icon stat-icon-abierta">
                <i class="bi bi-clock-history"></i>
            </div>
        </div>

        <div class="stat-card">
            <div>
                <div class="stat-card-title">En Atención</div>
                <div class="stat-card-value">{{ $inProgressCount }}</div>
            </div>
            <div class="stat-card-icon stat-icon-atencion">
                <i class="bi bi-tools"></i>
            </div>
        </div>

        <div class="stat-card">
            <div>
                <div class="stat-card-title">Resueltas</div>
                <div class="stat-card-value">{{ $resolvedCount }}</div>
            </div>
            <div class="stat-card-icon stat-icon-resuelta">
                <i class="bi bi-check-circle"></i>
            </div>
        </div>

        <div class="stat-card">
            <div>
                <div class="stat-card-title">Críticas</div>
                <div class="stat-card-value">{{ $urgencyStats['critica'] ?? 0 }}</div>
            </div>
            <div class="stat-card-icon stat-icon-critica">
                <i class="bi bi-exclamation-octagon"></i>
            </div>
        </div>
    </div>

    {{-- Gráficos rápidos de resumen --}}
    <div class="chart-panel-card">
        <div class="row align-items-center">
            <div class="col-md-6 mb-3 mb-md-0 border-end-md">
                <h6 class="fw-bold mb-2" style="color: var(--crud-text-strong);"><i class="bi bi-pie-chart me-1"></i> Distribución por Estado</h6>
                <div style="max-height: 160px; display: flex; justify-content: center;">
                    <canvas id="chartStatus" style="max-height: 160px; max-width: 320px;"></canvas>
                </div>
            </div>
            <div class="col-md-6">
                <h6 class="fw-bold mb-2" style="color: var(--crud-text-strong);"><i class="bi bi-bar-chart me-1"></i> Incidencias por Nivel de Urgencia</h6>
                <div style="max-height: 160px; display: flex; justify-content: center;">
                    <canvas id="chartUrgency" style="max-height: 160px; max-width: 320px;"></canvas>
                </div>
            </div>
        </div>
    </div>

    @php
        $heads = [
            'Código',
            'Fecha y hora',
            'Tipo de incidencia',
            'Urgencia',
            'Zona / Vehículo',
            'Estado',
            ['label' => 'Acciones', 'no-export' => true],
        ];

        $config = [
            'order' => [[1, 'desc']],
            'pageLength' => 5,
            'lengthMenu' => [5, 10, 25, 50],
            'layout' => [
                'topStart' => null,
                'topEnd' => null,
                'bottomStart' => ['pageLength', 'info'],
                'bottomEnd' => 'paging',
            ],
            'columnDefs' => [
                [
                    'targets' => [6],
                    'orderable' => false,
                    'searchable' => false,
                ],
            ],
            'language' => [
                'emptyTable' => 'No hay incidencias registradas',
                'info' => 'Mostrando _START_ a _END_ de _TOTAL_ incidencias',
                'infoEmpty' => 'Mostrando 0 a 0 de 0 incidencias',
                'infoFiltered' => '(filtrado de _MAX_ incidencias)',
                'lengthMenu' => 'Mostrar _MENU_ incidencias',
                'search' => 'Buscar:',
                'zeroRecords' => 'No se encontraron incidencias',
                'paginate' => [
                    'first' => 'Primero',
                    'last' => 'Último',
                    'next' => 'Siguiente',
                    'previous' => 'Anterior',
                ],
            ],
        ];
    @endphp

    <div class="card crud-table-card">
        <div class="card-body">
            {{-- Panel de Filtros según requerimiento SCRUM --}}
            <div class="crud-filters-panel">
                <form method="GET" action="{{ route('admin.incidents.index') }}" id="filter-form">
                    <div class="crud-filters" aria-label="Filtros de incidencias">
                        <label class="crud-filter-field crud-filter-global-field">
                            <span>Buscar</span>
                            <input type="search" id="incident-filter-global" name="search"
                                value="{{ request('search') }}" class="form-control"
                                placeholder="Código, descripción, zona o vehículo">
                        </label>

                        <label class="crud-filter-field">
                            <span>Tipo</span>
                            <select id="incident-filter-type" name="type_id" class="form-select">
                                <option value="">Todos los tipos</option>
                                @foreach ($incidentTypes as $type)
                                    <option value="{{ $type->id }}" {{ request('type_id') == $type->id ? 'selected' : '' }}>
                                        {{ $type->name }}
                                    </option>
                                @endforeach
                            </select>
                        </label>

                        <label class="crud-filter-field">
                            <span>Urgencia</span>
                            <select id="incident-filter-urgency" name="urgency" class="form-select">
                                <option value="">Todas las urgencias</option>
                                <option value="critica" {{ request('urgency') === 'critica' ? 'selected' : '' }}>Crítica</option>
                                <option value="alta" {{ request('urgency') === 'alta' ? 'selected' : '' }}>Alta</option>
                                <option value="media" {{ request('urgency') === 'media' ? 'selected' : '' }}>Media</option>
                                <option value="baja" {{ request('urgency') === 'baja' ? 'selected' : '' }}>Baja</option>
                            </select>
                        </label>

                        <label class="crud-filter-field">
                            <span>Estado</span>
                            <select id="incident-filter-status" name="status" class="form-select">
                                <option value="">Todos los estados</option>
                                <option value="abierta" {{ request('status') === 'abierta' ? 'selected' : '' }}>Abierta</option>
                                <option value="en_atencion" {{ request('status') === 'en_atencion' ? 'selected' : '' }}>En atención</option>
                                <option value="resuelta" {{ request('status') === 'resuelta' ? 'selected' : '' }}>Resuelta</option>
                                <option value="cerrada" {{ request('status') === 'cerrada' ? 'selected' : '' }}>Cerrada</option>
                            </select>
                        </label>

                        <label class="crud-filter-field">
                            <span>Zona</span>
                            <select id="incident-filter-zone" name="zone" class="form-select">
                                <option value="">Todas las zonas</option>
                                @foreach ($zones as $zName)
                                    <option value="{{ $zName }}" {{ request('zone') === $zName ? 'selected' : '' }}>{{ $zName }}</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="crud-filter-field">
                            <span>Vehículo</span>
                            <select id="incident-filter-vehicle" name="vehicle" class="form-select">
                                <option value="">Todos los vehículos</option>
                                @foreach ($vehicles as $vName)
                                    <option value="{{ $vName }}" {{ request('vehicle') === $vName ? 'selected' : '' }}>{{ $vName }}</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="crud-filter-field">
                            <span>Desde</span>
                            <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control">
                        </label>

                        <label class="crud-filter-field">
                            <span>Hasta</span>
                            <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control">
                        </label>

                        <div class="d-flex gap-2 align-items-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-funnel"></i> Filtrar
                            </button>
                            <a href="{{ route('admin.incidents.index') }}" class="btn btn-outline-secondary crud-filter-clear">
                                <i class="bi bi-arrow-counterclockwise"></i> Limpiar
                            </a>
                            <a href="{{ route('admin.incidents.export', request()->query()) }}" class="btn btn-outline-success" title="Exportar a CSV / Excel">
                                <i class="bi bi-file-earmark-excel"></i> Exportar
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            {{-- Tabla de listado --}}
            <div class="crud-data-panel">
                <x-adminlte-datatable id="incidents-table" class="crud-table" :heads="$heads" :config="$config">
                    @foreach ($incidents as $incident)
                        <tr>
                            <td>
                                <span class="badge" style="background: var(--crud-surface-muted); color: var(--crud-focus); border: 1px solid var(--crud-border);">{{ $incident->code }}</span>
                            </td>
                            <td>{{ $incident->reported_at?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="fw-semibold">{{ $incident->incidentType?->name ?? 'Sin tipo' }}</td>
                            <td>
                                @php
                                    $urgencyClasses = [
                                        'critica' => 'badge-urgency-critica',
                                        'alta' => 'badge-urgency-alta',
                                        'media' => 'badge-urgency-media',
                                        'baja' => 'badge-urgency-baja',
                                    ];
                                @endphp
                                <span class="badge {{ $urgencyClasses[$incident->urgency] ?? 'badge-secondary' }} px-2 py-1">
                                    {{ ucfirst($incident->urgency) }}
                                </span>
                            </td>
                            <td>
                                <div class="small">
                                    @if ($incident->zone)
                                        <div><i class="bi bi-geo-alt text-muted me-1"></i>{{ $incident->zone }}</div>
                                    @endif
                                    @if ($incident->vehicle)
                                        <div><i class="bi bi-truck text-muted me-1"></i>{{ $incident->vehicle }}</div>
                                    @endif
                                    @if (!$incident->zone && !$incident->vehicle)
                                        <span class="text-muted">No asignado</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @php
                                    $statusLabels = [
                                        'abierta' => 'Abierta',
                                        'en_atencion' => 'En atención',
                                        'resuelta' => 'Resuelta',
                                        'cerrada' => 'Cerrada',
                                    ];
                                    $statusClasses = [
                                        'abierta' => 'badge-status-abierta',
                                        'en_atencion' => 'badge-status-en_atencion',
                                        'resuelta' => 'badge-status-resuelta',
                                        'cerrada' => 'badge-status-cerrada',
                                    ];
                                @endphp
                                <span class="badge {{ $statusClasses[$incident->status] ?? 'badge-secondary' }} px-2 py-1 rounded-pill">
                                    {{ $statusLabels[$incident->status] ?? ucfirst($incident->status) }}
                                </span>
                            </td>
                            <td class="crud-actions-cell">
                                <div class="crud-actions">
                                    {{-- Ver detalle y gestionar atención (Fila 7 / N° 10) --}}
                                    <button type="button" class="crud-action crud-action-view js-incident-detail"
                                        data-bs-toggle="modal" data-bs-target="#incident-detail-modal"
                                        data-id="{{ $incident->id }}"
                                        data-code="{{ $incident->code }}"
                                        data-type="{{ $incident->incidentType?->name ?? 'Sin tipo' }}"
                                        data-urgency="{{ ucfirst($incident->urgency) }}"
                                        data-status="{{ $incident->status }}"
                                        data-status-label="{{ $statusLabels[$incident->status] ?? ucfirst($incident->status) }}"
                                        data-zone="{{ $incident->zone ?? 'No especificada' }}"
                                        data-vehicle="{{ $incident->vehicle ?? 'No especificado' }}"
                                        data-operation-code="{{ $incident->operation?->code ?? '' }}"
                                        data-operation-url="{{ $incident->operation ? route('admin.operations.show', $incident->operation) : '' }}"
                                        data-reporter="{{ $incident->user?->name ?? 'Operador de campo' }}"
                                        data-reported-at="{{ $incident->reported_at?->format('d/m/Y H:i') }}"
                                        data-description="{{ $incident->description }}"
                                        data-photo="{{ $incident->photo_path ? asset('storage/' . $incident->photo_path) : '' }}"
                                        data-lat="{{ $incident->latitude }}"
                                        data-lng="{{ $incident->longitude }}"
                                        data-show-url="{{ route('admin.incidents.show', $incident) }}"
                                        data-update-url="{{ route('admin.incidents.update-status', $incident) }}"
                                        title="Ver detalle y trazabilidad">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <a href="{{ route('admin.incidents.show', $incident) }}" class="crud-action crud-action-edit" title="Abrir ficha completa de incidencia">
                                        <i class="bi bi-box-arrow-up-right"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-adminlte-datatable>
            </div>
        </div>
    </div>

    @include('admin.incidents.modal_register')
    @include('admin.incidents.modal_detail')
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            // Inicializar DataTables
            const table = window.jQuery('#incidents-table').DataTable();

            // Gráfico 1: Estado
            const ctxStatus = document.getElementById('chartStatus');
            if (ctxStatus) {
                new Chart(ctxStatus, {
                    type: 'doughnut',
                    data: {
                        labels: ['Abiertas', 'En atención', 'Resueltas', 'Cerradas'],
                        datasets: [{
                            data: [
                                {{ $openCount }},
                                {{ $inProgressCount }},
                                {{ $resolvedCount }},
                                {{ $closedCount }}
                            ],
                            backgroundColor: ['#ffc107', '#17a2b8', '#28a745', '#6c757d']
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
                        }
                    }
                });
            }

            // Gráfico 2: Urgencia
            const ctxUrgency = document.getElementById('chartUrgency');
            if (ctxUrgency) {
                new Chart(ctxUrgency, {
                    type: 'bar',
                    data: {
                        labels: ['Crítica', 'Alta', 'Media', 'Baja'],
                        datasets: [{
                            label: 'Incidencias',
                            data: [
                                {{ $urgencyStats['critica'] ?? 0 }},
                                {{ $urgencyStats['alta'] ?? 0 }},
                                {{ $urgencyStats['media'] ?? 0 }},
                                {{ $urgencyStats['baja'] ?? 0 }}
                            ],
                            backgroundColor: ['#dc3545', '#fd7e14', '#ffc107', '#6c757d'],
                            borderRadius: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            y: { beginAtZero: true, ticks: { stepSize: 1 } }
                        }
                    }
                });
            }
        });
    </script>
@stop
