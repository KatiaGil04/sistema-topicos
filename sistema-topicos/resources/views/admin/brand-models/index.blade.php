@extends('layouts.admin.crud')

@section('title', 'Modelos | Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('crud-content')
    <x-admin.crud-header
        title="Modelos"
        description="Administra los modelos de vehículo asignados a cada marca"
        button-text="Registrar modelo"
        button-target="#vehicle-model-modal"
    />

    <div class="card crud-table-card">
        <div class="card-body">
            <div class="crud-filters-panel">
                <div class="crud-filters" aria-label="Filtros de modelos">
                    <label class="crud-filter-field crud-filter-global-field">
                        <span>Buscar</span>
                        <input type="search" id="vm-filter-global" class="form-control"
                            placeholder="Buscar por nombre, código o descripción">
                    </label>
                    <label class="crud-filter-field">
                        <span>Marca</span>
                        <select id="vm-filter-brand" class="form-select">
                            <option value="">Todas las marcas</option>
                            @foreach ($filterBrands as $brand)
                                <option value="{{ $brand->name }}">{{ $brand->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="crud-filter-field">
                        <span>Estado</span>
                        <select id="vm-filter-status" class="form-select">
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </label>
                    <button type="button" id="vm-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <table id="brand-models-table" class="table crud-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Código</th>
                            <th>Marca</th>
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

    @include('admin.brand-models.modal')
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            AdminCrud.initListing({
                table: '#brand-models-table',
                ajaxUrl: @json(route('admin.brand-models.index')),
                order: [[4, 'desc']],
                globalFilter: '#vm-filter-global',
                statusFilter: { input: '#vm-filter-status', column: 6 },
                extraFilters: [{ input: '#vm-filter-brand', column: 2 }],
                clearButton: '#vm-filter-clear',
                language: {
                    emptyTable: 'No hay modelos registrados',
                    infoEmpty: 'Mostrando 0 a 0 de 0 modelos',
                    infoFiltered: '(filtrado de _MAX_ modelos)',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ modelos',
                    zeroRecords: 'No se encontraron modelos',
                },
                columns: [
                    { data: 'name', render: window.jQuery.fn.dataTable.render.text() },
                    { data: 'code', render: window.jQuery.fn.dataTable.render.text() },
                    { data: 'brand_name', render: window.jQuery.fn.dataTable.render.text() },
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
                            modal: '#vehicle-model-modal',
                            editRoute: (id) => `{{ url('admin/brand-models') }}/${id}`,
                            toggleRoute: (id) => `{{ url('admin/brand-models') }}/${id}/status`,
                            deleteRoute: (id) => `{{ url('admin/brand-models') }}/${id}`,
                            deleteTitle: '¿Eliminar este modelo?',
                            entityLabel: (r) => r.name,
                            deactivateTitle: '¿Desactivar este modelo?',
                            activateTitle: '¿Activar este modelo?',
                            deactivateText: 'No aparecerá al registrar nuevos vehículos, pero se conserva en el historial.',
                            activateText: 'Volverá a estar disponible para nuevos vehículos.',
                        }),
                    },
                ],
            });
        });
    </script>
@stop
