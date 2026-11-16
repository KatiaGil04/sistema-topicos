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
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </label>
                    <button type="button" id="vt-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <table id="vehicle-types-table" class="table crud-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Descripción</th>
                            <th>Creación</th>
                            <th>Actualización</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    @include('admin.vehicle-types.modal')
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            AdminCrud.initListing({
                table: '#vehicle-types-table',
                ajaxUrl: @json(route('admin.vehicle-types.index')),
                order: [[2, 'desc']],
                globalFilter: '#vt-filter-global',
                statusFilter: { input: '#vt-filter-status', column: 4 },
                clearButton: '#vt-filter-clear',
                language: {
                    emptyTable: 'No hay tipos de vehículo registrados',
                    infoEmpty: 'Mostrando 0 a 0 de 0 tipos',
                    infoFiltered: '(filtrado de _MAX_ tipos)',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ tipos',
                    zeroRecords: 'No se encontraron tipos de vehículo',
                },
                columns: [
                    { data: 'name', render: window.jQuery.fn.dataTable.render.text() },
                    { data: 'description', render: (v) => v ? window.jQuery.fn.dataTable.render.text().display(v) : '—' },
                    { data: 'created_at_sort', render: (v, type, row) => type === 'display' ? row.created_at_full : v },
                    { data: 'updated_at_sort', render: (v, type, row) => type === 'display' ? row.updated_at_full : v },
                    {
                        data: 'status', orderable: false,
                        render: (v, type, row) => type === 'display'
                            ? AdminCrud.statusBadge(row, { 1: 'Activo', 0: 'Inactivo' })
                            : v,
                    },
                    {
                        data: null, orderable: false, searchable: false,
                        render: (row) => AdminCrud.actionsCell(row, {
                            modal: '#vehicle-type-modal',
                            editRoute: (id) => `{{ url('admin/vehicle-types') }}/${id}`,
                            toggleRoute: (id) => `{{ url('admin/vehicle-types') }}/${id}/status`,
                            deleteRoute: (id) => `{{ url('admin/vehicle-types') }}/${id}`,
                            deleteTitle: '¿Eliminar este tipo de vehículo?',
                            entityLabel: (r) => r.name,
                            deactivateTitle: '¿Desactivar este tipo?',
                            activateTitle: '¿Activar este tipo?',
                            deactivateText: 'No aparecerá al registrar nuevos vehículos, pero se conserva en el historial.',
                            activateText: 'Volverá a estar disponible para nuevos vehículos.',
                        }),
                    },
                ],
            });
        });
    </script>
@stop
