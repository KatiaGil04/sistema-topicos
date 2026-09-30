@extends('layouts.admin.crud')

@section('title', 'Tipos de vehículo | Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('crud-content')
    <x-admin.crud-header
        title="Tipos de vehículo"
        description="Administra los tipos de unidad que se usan en el servicio de recolección"
        button-text="Registrar tipo"
        button-target="#vehicle-type-modal"
    />

    @php
        $statusLabels = [
            'active' => 'Activo',
            'inactive' => 'Inactivo',
        ];

        $heads = [
            'Nombre',
            'Descripción',
            'Creación',
            'Actualización',
            'Estado',
            ['label' => 'Acciones', 'no-export' => true],
        ];

        $config = [
            'order' => [[2, 'desc']],
            'pageLength' => 5,
            'lengthMenu' => [5, 10, 25, 50],
            'autoWidth' => false,
            'layout' => [
                'topStart' => null,
                'topEnd' => null,
                'bottomStart' => ['pageLength', 'info'],
                'bottomEnd' => 'paging',
            ],
            'columnDefs' => [
                ['targets' => [5], 'orderable' => false, 'searchable' => false],
            ],
            'language' => [
                'emptyTable' => 'No hay tipos de vehículo registrados',
                'info' => 'Mostrando _START_ a _END_ de _TOTAL_ tipos',
                'infoEmpty' => 'Mostrando 0 a 0 de 0 tipos',
                'infoFiltered' => '(filtrado de _MAX_ tipos)',
                'lengthMenu' => 'Mostrar _MENU_',
                'zeroRecords' => 'No se encontraron tipos de vehículo',
                'paginate' => [
                    'first' => 'Primero',
                    'last' => 'Último',
                    'next' => 'Siguiente',
                    'previous' => 'Anterior',
                ],
            ],
        ];

        // Si el servidor rechazó el formulario, el modal se reabre con lo que escribió el usuario.
        $reopen = ($errors->any() && old('_mode'))
            ? ['mode' => old('_mode'), 'action' => old('_form_action'), 'values' => old()]
            : null;
    @endphp

    <div class="card crud-table-card">
        <div class="card-body">
            <div class="crud-filters-panel">
                <div class="crud-filters" aria-label="Filtros de tipos de vehículo">
                    <label class="crud-filter-field crud-filter-global-field">
                        <span>Buscar</span>
                        <input type="search" id="vt-filter-global" class="form-control"
                            placeholder="Buscar por nombre o descripción">
                    </label>
                    <label class="crud-filter-field">
                        <span>Estado</span>
                        <select id="vt-filter-status" class="form-select">
                            <option value="">Todos los estados</option>
                            @foreach ($statusLabels as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button type="button" id="vt-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <x-adminlte-datatable id="vehicle-types-table" class="crud-table" :heads="$heads" :config="$config">
                    @foreach ($vehicleTypes as $type)
                        @php
                            $record = [
                                'name' => $type->name,
                                'description' => $type->description,
                                'status' => $type->status,
                                'created_at' => $type->created_at?->format('d/m/Y H:i'),
                                'updated_at' => $type->updated_at?->format('d/m/Y H:i'),
                            ];
                        @endphp
                        <tr>
                            <td class="fw-semibold">{{ $type->name }}</td>
                            <td>{{ $type->description ?: '—' }}</td>
                            <td data-order="{{ $type->created_at?->format('Y-m-d H:i:s') }}">
                                {{ $type->created_at?->format('d/m/Y') }}
                            </td>
                            <td data-order="{{ $type->updated_at?->format('Y-m-d H:i:s') }}">
                                {{ $type->updated_at?->format('d/m/Y') }}
                            </td>
                            <td data-search="{{ $type->status }} {{ $statusLabels[$type->status] ?? '' }}">
                                <span class="crud-status crud-status-{{ $type->isActive() ? 'active' : 'inactive' }}">
                                    {{ $statusLabels[$type->status] ?? 'Inactivo' }}
                                </span>
                            </td>
                            <td class="crud-actions-cell">
                                <div class="crud-actions">
                                    <button type="button" class="crud-action crud-action-view"
                                        data-bs-toggle="modal" data-bs-target="#vehicle-type-modal"
                                        data-crud-mode="view" data-record="{{ json_encode($record) }}"
                                        title="Ver detalle" aria-label="Ver detalle de {{ $type->name }}">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <button type="button" class="crud-action crud-action-edit"
                                        data-bs-toggle="modal" data-bs-target="#vehicle-type-modal"
                                        data-crud-mode="edit" data-record="{{ json_encode($record) }}"
                                        data-action="{{ route('admin.vehicle-types.update', $type) }}"
                                        title="Editar" aria-label="Editar {{ $type->name }}">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form action="{{ route('admin.vehicle-types.toggle-status', $type) }}" method="POST"
                                        class="d-inline" data-confirm
                                        data-confirm-title="{{ $type->isActive() ? '¿Desactivar este tipo?' : '¿Activar este tipo?' }}"
                                        data-confirm-text="{{ $type->isActive()
                                            ? 'No aparecerá al registrar nuevos vehículos, pero se conserva en el historial.'
                                            : 'Volverá a estar disponible para nuevos vehículos.' }}"
                                        data-confirm-button="{{ $type->isActive() ? 'Sí, desactivar' : 'Sí, activar' }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                            class="crud-action {{ $type->isActive() ? 'crud-action-toggle-on' : 'crud-action-toggle-off' }}"
                                            title="{{ $type->isActive() ? 'Desactivar' : 'Activar' }}"
                                            aria-label="{{ $type->isActive() ? 'Desactivar' : 'Activar' }} {{ $type->name }}">
                                            <i class="bi {{ $type->isActive() ? 'bi-toggle-on' : 'bi-toggle-off' }}"></i>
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

    @include('admin.vehicle-types.modal', ['reopen' => $reopen])
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            const $ = window.jQuery;
            const table = $('#vehicle-types-table').DataTable();

            $('#vt-filter-global').on('input', function () {
                table.search(this.value).draw();
            });

            // Columna 4 = estado. Se busca por el valor interno (active/inactive) al inicio del texto,
            // porque "activo" también está contenido dentro de "inactivo".
            $('#vt-filter-status').on('change', function () {
                table.column(4).search(this.value ? '^' + this.value + '\\b' : '', true, false).draw();
            });

            $('#vt-filter-clear').on('click', function () {
                $('#vt-filter-global, #vt-filter-status').val('');
                table.search('').columns().search('').draw();
            });
        });
    </script>
@stop
