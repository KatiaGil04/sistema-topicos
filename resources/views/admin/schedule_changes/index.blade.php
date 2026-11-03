@extends('layouts.admin.crud')

@section('title', 'Cambios de Programaciones - Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('css')
    @parent
    <style>
        .change-type-badge {
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.75rem;
            font-weight: 700;
            padding: 0.25rem 0.65rem;
        }
        .change-type-turno {
            background-color: #f59e0b;
            color: #1e293b;
        }
        .change-type-vehiculo {
            background-color: #10b981;
            color: #ffffff;
        }
        .change-type-conductor {
            background-color: #0284c7;
            color: #ffffff;
        }
        .change-type-ocupante {
            background-color: #6366f1;
            color: #ffffff;
        }
        .change-type-fecha {
            background-color: #8b5cf6;
            color: #ffffff;
        }
        .change-dot-before {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #dc2626;
            display: inline-block;
            flex-shrink: 0;
        }
        .change-dot-after {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #16a34a;
            display: inline-block;
            flex-shrink: 0;
        }
    </style>
@stop

@section('crud-content')
    <x-admin.crud-header
        title="Cambios de Programaciones"
        description="Muestra el listado de los cambios realizados a las programaciones: cambios de turnos, conductores, ocupantes y vehículos"
        button-text="Nuevo Cambio Masivo"
        button-target="#massive-change-modal"
    />

    @php
        $heads = [
            'Tipo de Cambio',
            'Fecha Cambio',
            'Antes',
            'Después',
            'Realizado Por',
            ['label' => 'Acciones', 'no-export' => true],
        ];

        $config = [
            'order' => [[1, 'desc']],
            'pageLength' => 10,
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
                'emptyTable' => 'No se han registrado cambios en las programaciones',
                'info' => 'Mostrando _START_ a _END_ de _TOTAL_ registros',
                'infoEmpty' => 'Mostrando 0 a 0 de 0 registros',
                'infoFiltered' => '(filtrado de _MAX_ registros)',
                'lengthMenu' => 'Mostrar _MENU_ registros',
                'search' => 'Buscar:',
                'zeroRecords' => 'No se encontraron cambios coincidentes',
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
            {{-- Filtros de Fecha de Inicio, Fecha de Fin y Tipo de Cambio (Avance 06 - 2.b.1) --}}
            <div class="crud-filters-panel">
                <form method="GET" action="{{ route('admin.schedule-changes.index') }}">
                    <div class="crud-filters" aria-label="Filtros de cambios de programación">
                        <label class="crud-filter-field">
                            <span>Fecha de Inicio</span>
                            <input type="date" name="start_date" value="{{ request('start_date') }}" class="form-control">
                        </label>

                        <label class="crud-filter-field">
                            <span>Fecha de Fin</span>
                            <input type="date" name="end_date" value="{{ request('end_date') }}" class="form-control">
                        </label>

                        <label class="crud-filter-field">
                            <span>Tipo de cambio</span>
                            <select name="type" class="form-select">
                                <option value="">Todos los tipos</option>
                                <option value="turno" {{ request('type') === 'turno' ? 'selected' : '' }}>Turno</option>
                                <option value="fecha" {{ request('type') === 'fecha' ? 'selected' : '' }}>Fecha</option>
                                <option value="conductor" {{ request('type') === 'conductor' ? 'selected' : '' }}>Conductor</option>
                                <option value="ocupante" {{ request('type') === 'ocupante' ? 'selected' : '' }}>Ocupante / Ayudante</option>
                                <option value="vehiculo" {{ request('type') === 'vehiculo' ? 'selected' : '' }}>Vehículo</option>
                            </select>
                        </label>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm px-3" style="height: 2.125rem;">
                                <i class="bi bi-funnel-fill me-1"></i> Filtrar
                            </button>
                            <a href="{{ route('admin.schedule-changes.index') }}" class="btn btn-outline-secondary crud-filter-clear">
                                <i class="bi bi-x-lg"></i>
                                <span>Limpiar</span>
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <div class="crud-data-panel">
                <x-adminlte-datatable id="schedule-changes-table" class="crud-table" :heads="$heads" :config="$config">
                    @foreach ($changes as $change)
                        @php
                            $typeInfo = match ($change->type) {
                                'turno', 'Turno' => ['label' => 'Turno', 'class' => 'change-type-turno', 'icon' => 'bi-clock-fill'],
                                'fecha', 'Fecha' => ['label' => 'Fecha', 'class' => 'change-type-fecha', 'icon' => 'bi-calendar-event-fill'],
                                'vehiculo', 'Vehículo' => ['label' => 'Vehículo', 'class' => 'change-type-vehiculo', 'icon' => 'bi-truck'],
                                'conductor' => ['label' => 'Conductor', 'class' => 'change-type-conductor', 'icon' => 'bi-person-vcard-fill'],
                                'Personal' => ['label' => 'Personal', 'class' => 'change-type-ocupante', 'icon' => 'bi-person-fill'],
                                default => ['label' => 'Ocupante', 'class' => 'change-type-ocupante', 'icon' => 'bi-person-fill'],
                            };
                        @endphp
                        <tr>
                            <td>
                                <span class="change-type-badge {{ $typeInfo['class'] }}">
                                    <i class="bi {{ $typeInfo['icon'] }}"></i> {{ $typeInfo['label'] }}
                                </span>
                            </td>
                            <td>
                                <div class="fw-semibold" style="color: var(--crud-text-strong);">
                                    <i class="bi bi-calendar3 text-muted me-1"></i>{{ $change->substituted_at?->format('d/m/Y') ?? $change->created_at?->format('d/m/Y') }}
                                </div>
                                <small class="text-muted">
                                    <i class="bi bi-clock me-1"></i>{{ $change->substituted_at?->format('H:i') ?? $change->created_at?->format('H:i') }}
                                    @if ($change->operation)
                                        · <span class="fw-semibold">{{ $change->operation->code }}</span>
                                    @endif
                                </small>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="change-dot-before"></span>
                                    <div>
                                        <div class="fw-semibold" style="color: var(--crud-text-strong);">{{ $change->outgoing_resource }}</div>
                                        <div class="small text-muted">
                                            <i class="bi bi-calendar-event text-danger me-1"></i>Fecha prog. antes: <strong>{{ $change->previousDateFormatted() }}</strong>
                                        </div>
                                        @if ($change->operation?->zone)
                                            <small class="text-muted">{{ $change->operation->zone }}</small>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="change-dot-after"></span>
                                    <div>
                                        <div class="fw-semibold" style="color: var(--crud-text-strong);">{{ $change->incoming_resource }}</div>
                                        <div class="small text-muted">
                                            <i class="bi bi-calendar-check text-success me-1"></i>Fecha prog. después: <strong>{{ $change->newDateFormatted() }}</strong>
                                        </div>
                                        <small class="text-muted">{{ $change->reason }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-person-circle text-secondary fs-6"></i>
                                    <div>
                                        <div class="fw-semibold" style="color: var(--crud-text-strong);">{{ $change->authorized_by ?? 'Supervisor' }}</div>
                                        <small class="text-muted">Autorizado</small>
                                    </div>
                                </div>
                            </td>
                            <td class="crud-actions-cell">
                                <div class="crud-actions">
                                    {{-- Ver Detalles del Cambio (Avance 06 - 2.b.3) --}}
                                    <button type="button" class="crud-action crud-action-view js-view-change-detail"
                                        data-id="{{ $change->id }}"
                                        data-url="{{ route('admin.schedule-changes.show', $change) }}"
                                        title="Ver detalle del cambio #{{ $change->id }}">
                                        <i class="bi bi-eye"></i>
                                    </button>

                                    {{-- Eliminar --}}
                                    <form action="{{ route('admin.schedule-changes.destroy', $change) }}" method="POST"
                                        class="frmEliminar d-inline"
                                        data-item-name="el cambio #{{ $change->id }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="crud-action crud-action-delete"
                                            title="Eliminar cambio #{{ $change->id }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-adminlte-datatable>
            </div>
        </div>
    </div>

    @include('admin.schedule_changes.modal_massive')
    @include('admin.schedule_changes.modal_detail')
@stop

