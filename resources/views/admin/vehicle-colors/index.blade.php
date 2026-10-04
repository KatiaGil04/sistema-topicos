@extends('layouts.admin.crud')

@section('title', 'Colores | Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('crud-content')
    <x-admin.crud-header
        title="Colores"
        description="Administra los colores disponibles para la flota de vehículos"
        button-text="Nuevo color"
        button-target="#color-modal"
    />

    <div class="card crud-table-card">
        <div class="card-body">
            <div class="crud-filters-panel">
                <div class="crud-filters" aria-label="Filtros de colores">
                    <label class="crud-filter-field crud-filter-global-field">
                        <span>Buscar</span>
                        <input type="search" id="color-filter-global" class="form-control"
                            placeholder="Buscar por nombre o descripción">
                    </label>
                    <label class="crud-filter-field">
                        <span>Estado</span>
                        <select id="color-filter-status" class="form-select">
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </label>
                    <button type="button" id="color-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <table id="colors-table" class="table crud-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Color</th>
                            <th>Nombre</th>
                            <th>Código</th>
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

    @include('admin.vehicle-colors.modal')
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            AdminCrud.initListing({
                table: '#colors-table',
                ajaxUrl: @json(route('admin.vehicle-colors.index')),
                order: [[4, 'desc']],
                globalFilter: '#color-filter-global',
                statusFilter: { input: '#color-filter-status', column: 6 },
                clearButton: '#color-filter-clear',
                language: {
                    emptyTable: 'No hay colores registrados',
                    infoEmpty: 'Mostrando 0 a 0 de 0 colores',
                    infoFiltered: '(filtrado de _MAX_ colores)',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ colores',
                    zeroRecords: 'No se encontraron colores',
                },
                columns: [
                    {
                        data: 'rgb_code', orderable: false, searchable: false,
                        render: (value) => `<span class="crud-color-swatch" style="background:${value}" title="${value}"></span>`,
                    },
                    { data: 'name', render: window.jQuery.fn.dataTable.render.text() },
                    { data: 'rgb_code', render: window.jQuery.fn.dataTable.render.text() },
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
                            modal: '#color-modal',
                            editRoute: (id) => `{{ url('admin/vehicle-colors') }}/${id}`,
                            toggleRoute: (id) => `{{ url('admin/vehicle-colors') }}/${id}/status`,
                            deleteRoute: (id) => `{{ url('admin/vehicle-colors') }}/${id}`,
                            deleteTitle: '¿Eliminar este color?',
                            entityLabel: (r) => r.name,
                            deactivateTitle: '¿Desactivar este color?',
                            activateTitle: '¿Activar este color?',
                        }),
                    },
                ],
            });
        });
    </script>
@stop
