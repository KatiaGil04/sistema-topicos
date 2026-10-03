@extends('layouts.admin.crud')

@section('title', 'Tipos de incidencia - Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('crud-content')
    <x-admin.crud-header
        title="Catálogo de tipos de incidencia"
        description="Administra los tipos de incidencia reportados en campo durante las operaciones"
        button-text="Registrar tipo"
        button-target="#incident-type-crud-modal"
    />

    @php
        $heads = [
            'Nombre',
            'Descripción',
            'Urgencia sugerida',
            'Creación',
            'Estado',
            ['label' => 'Acciones', 'no-export' => true],
        ];

        $urgencies = [
            'baja' => 'Baja',
            'media' => 'Media',
            'alta' => 'Alta',
            'critica' => 'Crítica',
        ];

        $statuses = [
            'active' => 'Activo',
            'inactive' => 'Inactivo',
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
                'emptyTable' => 'No hay tipos de incidencia registrados',
                'info' => 'Mostrando _START_ a _END_ de _TOTAL_ tipos',
                'infoEmpty' => 'Mostrando 0 a 0 de 0 tipos',
                'infoFiltered' => '(filtrado de _MAX_ tipos)',
                'lengthMenu' => 'Mostrar _MENU_ tipos',
                'search' => 'Buscar:',
                'zeroRecords' => 'No se encontraron registros coincidentes',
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
            <div class="crud-filters-panel">
                <div class="crud-filters" aria-label="Filtros de tipos de incidencia">
                    <label class="crud-filter-field crud-filter-global-field">
                        <span>Buscar</span>
                        <input type="search" id="type-filter-global" class="form-control"
                            placeholder="Buscar por nombre o descripción">
                    </label>

                    <label class="crud-filter-field">
                        <span>Urgencia</span>
                        <select id="type-filter-urgency" class="form-select">
                            <option value="">Todas las urgencias</option>
                            @foreach ($urgencies as $urgKey => $urgLabel)
                                <option value="{{ $urgLabel }}">{{ $urgLabel }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="crud-filter-field">
                        <span>Estado</span>
                        <select id="type-filter-status" class="form-select">
                            <option value="">Todos los estados</option>
                            @foreach ($statuses as $statKey => $statLabel)
                                <option value="{{ $statLabel }}">{{ $statLabel }}</option>
                            @endforeach
                        </select>
                    </label>

                    <button type="button" id="type-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <x-adminlte-datatable id="incident-types-table" class="crud-table" :heads="$heads" :config="$config">
                    @foreach ($incidentTypes as $type)
                        <tr>
                            <td class="fw-semibold" style="color: var(--crud-text-strong);">{{ $type->name }}</td>
                            <td>{{ $type->description ?? 'Sin descripción' }}</td>
                            <td>
                                @if ($type->suggested_urgency === 'baja')
                                    <span class="badge bg-secondary text-white">Baja</span>
                                @elseif ($type->suggested_urgency === 'media')
                                    <span class="badge bg-info text-dark">Media</span>
                                @elseif ($type->suggested_urgency === 'alta')
                                    <span class="badge bg-warning text-dark">Alta</span>
                                @elseif ($type->suggested_urgency === 'critica')
                                    <span class="badge bg-danger text-white">Crítica</span>
                                @else
                                    <span class="text-muted small">No definida</span>
                                @endif
                            </td>
                            <td>{{ $type->created_at?->format('d/m/Y') }}</td>
                            <td>
                                <span class="crud-status {{ $type->status === 'active' ? 'crud-status-active' : 'crud-status-inactive' }}">
                                    {{ $type->status === 'active' ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>
                            <td class="crud-actions-cell">
                                <div class="crud-actions">
                                    {{-- Ver detalle --}}
                                    <button type="button" class="crud-action crud-action-view js-type-view"
                                        data-bs-toggle="modal" data-bs-target="#incident-type-crud-modal"
                                        data-name="{{ $type->name }}"
                                        data-description="{{ $type->description ?? '' }}"
                                        data-urgency="{{ $type->suggested_urgency ?? '' }}"
                                        data-status="{{ $type->status }}"
                                        data-created-at="{{ $type->created_at?->format('d/m/Y H:i') }}"
                                        data-updated-at="{{ $type->updated_at?->format('d/m/Y H:i') }}"
                                        title="Ver detalle de {{ $type->name }}" aria-label="Ver detalle de {{ $type->name }}">
                                        <i class="bi bi-eye"></i>
                                    </button>

                                    {{-- Editar --}}
                                    <button type="button" class="crud-action crud-action-edit js-type-edit"
                                        data-bs-toggle="modal" data-bs-target="#incident-type-crud-modal"
                                        data-action="{{ route('admin.incident-types.update', $type) }}"
                                        data-name="{{ $type->name }}"
                                        data-description="{{ $type->description ?? '' }}"
                                        data-urgency="{{ $type->suggested_urgency ?? '' }}"
                                        data-status="{{ $type->status }}"
                                        title="Editar {{ $type->name }}">
                                        <i class="bi bi-pencil"></i>
                                    </button>

                                    {{-- Interruptor activar / desactivar con confirmación --}}
                                    <form action="{{ route('admin.incident-types.toggle-status', $type) }}" method="POST"
                                        class="frmToggleEstado d-inline"
                                        data-action-name="{{ $type->status === 'active' ? 'desactivar' : 'activar' }}"
                                        data-item-name="{{ $type->name }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="crud-action"
                                            title="{{ $type->status === 'active' ? 'Desactivar' : 'Activar' }} {{ $type->name }}"
                                            style="color: {{ $type->status === 'active' ? '#28a745' : '#6c757d' }};">
                                            <i class="bi {{ $type->status === 'active' ? 'bi-toggle-on' : 'bi-toggle-off' }}" style="font-size: 1.25rem;"></i>
                                        </button>
                                    </form>

                                    {{-- Eliminar --}}
                                    <form action="{{ route('admin.incident-types.destroy', $type) }}" method="POST"
                                        class="frmEliminar d-inline"
                                        data-item-name="{{ $type->name }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="crud-action crud-action-delete"
                                            title="Eliminar {{ $type->name }}">
                                            <i class="bi bi-trash3"></i>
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

    @include('admin.incident_types.modal')
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            const table = window.jQuery('#incident-types-table').DataTable();

            // Búsqueda global
            window.jQuery('#type-filter-global').on('input', function() {
                table.search(this.value).draw();
            });

            // Filtro por urgencia sugerida (columna 2)
            window.jQuery('#type-filter-urgency').on('change', function() {
                table.column(2).search(this.value).draw();
            });

            // Filtro por estado (columna 4)
            window.jQuery('#type-filter-status').on('change', function() {
                table.column(4).search(this.value).draw();
            });

            // Limpiar filtros
            window.jQuery('#type-filter-clear').on('click', function() {
                window.jQuery('#type-filter-global, #type-filter-urgency, #type-filter-status').val('');
                table.search('').columns().search('').draw();
            });
        });

        // Confirmación para eliminar
        $(document).on('submit', '.frmEliminar', function(e) {
            e.preventDefault();
            const itemName = $(this).data('item-name') || 'este registro';

            Swal.fire({
                title: '¿Está seguro de eliminar?',
                html: `Se eliminará <strong>${itemName}</strong>.<br><small class="text-muted">Si tiene incidencias asociadas, el sistema solo lo desactivará por seguridad.</small>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#012549',
                cancelButtonColor: '#991d1d',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    this.submit();
                }
            });
        });

        // Confirmación para el interruptor de desactivar/activar
        $(document).on('submit', '.frmToggleEstado', function(e) {
            e.preventDefault();
            const actionName = $(this).data('action-name');
            const itemName = $(this).data('item-name');

            Swal.fire({
                title: `¿Desea ${actionName} este tipo de incidencia?`,
                text: `${itemName}`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#012549',
                cancelButtonColor: '#6c757d',
                confirmButtonText: `Sí, ${actionName}`,
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    this.submit();
                }
            });
        });
    </script>
@stop
