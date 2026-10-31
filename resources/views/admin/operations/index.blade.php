@extends('layouts.admin.crud')

@section('title', 'Operación del día e Inicio de Recorrido - Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('css')
    @parent
    <style>
        .stats-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
            margin: 0 2.5rem 1.25rem;
        }

        .summary-card {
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

        .summary-card:hover {
            transform: translateY(-2px);
            border-color: var(--crud-focus);
            box-shadow: var(--crud-shadow);
        }

        .summary-val {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--crud-text-strong);
            line-height: 1;
        }

        .summary-lbl {
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            color: var(--crud-text-muted);
            margin-bottom: 0.25rem;
        }

        .attendance-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 4px;
        }

        .attendance-asistio { background-color: #28a745; box-shadow: 0 0 0 2px rgba(40,167,69,0.2); }
        .attendance-falto { background-color: #dc3545; box-shadow: 0 0 0 2px rgba(220,53,69,0.2); }
        .attendance-justificado { background-color: #ffc107; box-shadow: 0 0 0 2px rgba(255,193,7,0.2); }
        .attendance-pendiente { background-color: #6c757d; }

        .crew-pill {
            background: var(--crud-surface-muted);
            border: 1px solid var(--crud-border);
            color: var(--crud-text);
            border-radius: 6px;
            padding: 2px 8px;
            font-size: 0.78rem;
            display: inline-flex;
            align-items: center;
            margin: 2px 0;
        }

        .op-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.25rem 0.65rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .op-status-PROGRAMADA { background: var(--crud-surface-muted); color: var(--crud-text-strong); border: 1px solid var(--crud-border); }
        .op-status-REPROGRAMADO { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .op-status-EN_RECORRIDO { background: rgba(27, 95, 158, 0.25); color: var(--crud-focus); border: 1px solid var(--crud-focus); animation: pulse 2s infinite; }
        .op-status-FINALIZADA { background: var(--crud-status-active-bg); color: var(--crud-status-active-text); }
        .op-status-CANCELADA { background: var(--crud-status-inactive-bg); color: var(--crud-status-inactive-text); }

        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.65; }
            100% { opacity: 1; }
        }

        @media (max-width: 767.98px) {
            .stats-summary {
                margin: 0 1rem 1rem;
            }
        }
    </style>
@stop

@section('crud-content')
    <x-admin.crud-header
        title="Operación del día e inicio de recorrido"
        description="Supervisión de programaciones diarias, semáforo de asistencia y despacho de operaciones a campo"
        button-text="Monitoreo satelital"
        button-route="{{ route('admin.operations.monitoring') }}"
        button-icon="bi bi-broadcast"
    />

    {{-- Tarjetas de resumen del día --}}
    <div class="stats-summary">
        <div class="summary-card">
            <div>
                <div class="summary-lbl">Programadas Hoy</div>
                <div class="summary-val">{{ $totalToday }}</div>
            </div>
            <div class="fs-2 text-primary"><i class="bi bi-calendar-check"></i></div>
        </div>

        <div class="summary-card">
            <div>
                <div class="summary-lbl">Por Iniciar</div>
                <div class="summary-val text-warning">{{ $pending }}</div>
            </div>
            <div class="fs-2 text-warning"><i class="bi bi-hourglass-split"></i></div>
        </div>

        <div class="summary-card">
            <div>
                <div class="summary-lbl">En Recorrido</div>
                <div class="summary-val text-info">{{ $inProgress }}</div>
            </div>
            <div class="fs-2 text-info"><i class="bi bi-truck"></i></div>
        </div>

        <div class="summary-card">
            <div>
                <div class="summary-lbl">Finalizadas</div>
                <div class="summary-val text-success">{{ $completed }}</div>
            </div>
            <div class="fs-2 text-success"><i class="bi bi-check2-circle"></i></div>
        </div>
    </div>

    @if (session('start_errors'))
        <div class="mx-4 mb-3 alert alert-warning alert-dismissible fade show" role="alert">
            <h6 class="alert-heading fw-bold mb-2">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> Requisitos no cumplidos para iniciar:
            </h6>
            <ul class="mb-0 small">
                @foreach (session('start_errors') as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @php
        $heads = [
            'Operación / Horario',
            'Zona y Recorrido',
            'Vehículo',
            'Semáforo de Tripulación',
            'Estado',
            ['label' => 'Acciones', 'no-export' => true],
        ];

        $config = [
            'order' => [[0, 'asc']],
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
                    'targets' => [5],
                    'orderable' => false,
                    'searchable' => false,
                ],
            ],
            'language' => [
                'emptyTable' => 'No hay operaciones programadas para hoy',
                'info' => 'Mostrando _START_ a _END_ de _TOTAL_ operaciones',
                'infoEmpty' => 'Mostrando 0 a 0 de 0 operaciones',
                'infoFiltered' => '(filtrado de _MAX_ operaciones)',
                'lengthMenu' => 'Mostrar _MENU_ operaciones',
                'search' => 'Buscar:',
                'zeroRecords' => 'No se encontraron operaciones coincidentes',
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
            {{-- Panel de Filtros --}}
            <div class="crud-filters-panel">
                <form method="GET" action="{{ route('admin.operations.index') }}">
                    <div class="crud-filters" aria-label="Filtros de operaciones">
                        <label class="crud-filter-field">
                            <span>Fecha</span>
                            <input type="date" name="date" value="{{ request('date', today()->format('Y-m-d')) }}" class="form-control">
                        </label>

                        <label class="crud-filter-field">
                            <span>Turno</span>
                            <select name="shift" class="form-select">
                                <option value="">Todos los turnos</option>
                                @foreach ($availableShifts as $shiftItem)
                                    <option value="{{ $shiftItem->name }}" {{ request('shift') === $shiftItem->name ? 'selected' : '' }}>
                                        {{ $shiftItem->name }}
                                    </option>
                                @endforeach
                            </select>
                        </label>

                        <label class="crud-filter-field">
                            <span>Zona</span>
                            <select name="zone" class="form-select">
                                <option value="">Todas las zonas</option>
                                @foreach ($availableZones as $zoneItem)
                                    <option value="{{ $zoneItem->name }}" {{ request('zone') === $zoneItem->name ? 'selected' : '' }}>
                                        {{ $zoneItem->name }}
                                    </option>
                                @endforeach
                            </select>
                        </label>

                        <label class="crud-filter-field">
                            <span>Estado</span>
                            <select name="status" class="form-select">
                                <option value="">Todos los estados</option>
                                <option value="PROGRAMADA" {{ request('status') === 'PROGRAMADA' ? 'selected' : '' }}>PROGRAMADA</option>
                                <option value="REPROGRAMADO" {{ request('status') === 'REPROGRAMADO' ? 'selected' : '' }}>REPROGRAMADO</option>
                                <option value="EN_RECORRIDO" {{ request('status') === 'EN_RECORRIDO' ? 'selected' : '' }}>EN RECORRIDO</option>
                                <option value="FINALIZADA" {{ request('status') === 'FINALIZADA' ? 'selected' : '' }}>FINALIZADA</option>
                                <option value="CANCELADA" {{ request('status') === 'CANCELADA' ? 'selected' : '' }}>CANCELADA</option>
                            </select>
                        </label>

                        <div class="d-flex gap-2 align-items-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-funnel"></i> Filtrar
                            </button>
                            <a href="{{ route('admin.operations.index') }}" class="btn btn-outline-secondary crud-filter-clear">
                                <i class="bi bi-arrow-counterclockwise"></i> Hoy
                            </a>
                            <a href="{{ route('admin.operations.monitoring') }}" class="btn btn-outline-info">
                                <i class="bi bi-broadcast"></i> Ver en Mapa
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            {{-- Tabla de Operaciones con Semáforo de Asistencia --}}
            <div class="crud-data-panel">
                <x-adminlte-datatable id="operations-table" class="crud-table" :heads="$heads" :config="$config">
                    @foreach ($operations as $op)
                        @php
                            $reasons = [];
                            $canStart = $op->canStart($reasons);
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-bold" style="color: var(--crud-text-strong);">{{ $op->code }}</div>
                                <div class="small text-muted">{{ $op->shift }}</div>
                                <div class="small" style="color: var(--crud-text-muted);">
                                    <i class="bi bi-clock me-1"></i>Prog: {{ $op->scheduled_start_time ?? '--:--' }} - {{ $op->scheduled_end_time ?? '--:--' }}
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold" style="color: var(--crud-focus);">{{ $op->zone }}</div>
                                <div class="small text-muted">{{ $op->route_name }}</div>
                            </td>
                            <td>
                                <div style="color: var(--crud-text-strong);">{{ $op->vehicle }}</div>
                                @if ($op->vehicle_status === 'disponible')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-0 small">
                                        <i class="bi bi-check-circle"></i> Disponible
                                    </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-0 small">
                                        <i class="bi bi-cone-striped"></i> En mantenimiento
                                    </span>
                                @endif
                            </td>
                            <td>
                                {{-- Semáforo de asistencia de integrantes según SCRUM --}}
                                <div class="d-flex flex-column gap-1">
                                    @forelse ($op->activeCrews as $member)
                                        <div class="crew-pill" title="Asistencia: {{ ucfirst($member->attendance_status) }}">
                                            <span class="attendance-dot attendance-{{ $member->attendance_status }}"></span>
                                            <span class="fw-semibold me-1">{{ $member->role }}:</span>
                                            <span>{{ $member->person_name }}</span>
                                        </div>
                                    @empty
                                        <span class="badge bg-danger-subtle text-danger">Sin tripulación asignada</span>
                                    @endforelse
                                </div>
                            </td>
                            <td>
                                <span class="op-status-badge op-status-{{ $op->status }}">
                                    @if ($op->status === 'EN_RECORRIDO')
                                        <i class="bi bi-record-circle text-danger me-1"></i>
                                    @endif
                                    {{ str_replace('_', ' ', $op->status) }}
                                </span>
                                @if ($op->real_start_time)
                                    <div class="small text-muted mt-1">
                                        Inicio real: {{ $op->real_start_time->format('H:i') }}
                                    </div>
                                @endif
                                @if ($op->compacted_count > 0)
                                    <div class="small text-primary fw-semibold">
                                        {{ $op->compacted_count }} compactadas
                                    </div>
                                @endif
                            </td>
                            <td class="crud-actions-cell">
                                <div class="crud-actions">
                                    {{-- Botón Iniciar Recorrido (con confirmación en modal según SCRUM) --}}
                                    @if (in_array($op->status, ['PROGRAMADA', 'REPROGRAMADO']))
                                        <button type="button" class="btn btn-sm {{ $canStart ? 'btn-success' : 'btn-outline-secondary' }} js-btn-start"
                                            data-bs-toggle="modal" data-bs-target="#modal-start-operation"
                                            data-code="{{ $op->code }}"
                                            data-zone="{{ $op->zone }}"
                                            data-vehicle="{{ $op->vehicle }}"
                                            data-can-start="{{ $canStart ? '1' : '0' }}"
                                            data-reasons="{{ json_encode($reasons) }}"
                                            data-action="{{ route('admin.operations.start', $op) }}"
                                            title="Iniciar recorrido">
                                            <i class="bi bi-play-fill"></i> Iniciar
                                        </button>
                                    @elseif ($op->status === 'EN_RECORRIDO')
                                        <a href="{{ route('admin.operations.tracking', $op) }}" class="btn btn-sm btn-primary"
                                            title="Ir al seguimiento de recorrido en campo">
                                            <i class="bi bi-geo-alt"></i> En curso
                                        </a>
                                    @endif

                                    {{-- Botón Sustituciones (personal y vehículo - Fila 11) --}}
                                    @if ($op->status !== 'FINALIZADA' && $op->status !== 'CANCELADA')
                                        <button type="button" class="crud-action text-warning js-btn-substitute"
                                            data-bs-toggle="modal" data-bs-target="#modal-substitute"
                                            data-code="{{ $op->code }}"
                                            data-vehicle="{{ $op->vehicle }}"
                                            data-crews="{{ json_encode($op->activeCrews->map(fn($c) => ['name' => $c->person_name, 'role' => $c->role])->values()) }}"
                                            data-action="{{ route('admin.operations.substitute', $op) }}"
                                            title="Sustituir personal o vehículo">
                                            <i class="bi bi-arrow-left-right fs-5"></i>
                                        </button>
                                    @endif

                                    {{-- Ver detalle de operación (Fila 12) --}}
                                    <a href="{{ route('admin.operations.show', $op) }}" class="crud-action crud-action-view"
                                        title="Ver detalle completo de operación">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-adminlte-datatable>
            </div>
        </div>
    </div>

    {{-- Modal de Inicio de Recorrido con Validación según SCRUM --}}
    @include('admin.operations.modal_start')

    {{-- Modal de Sustituciones de 2 pasos según SCRUM --}}
    @include('admin.operations.modal_substitute')
@stop
