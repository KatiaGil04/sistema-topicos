@extends('layouts.admin.crud')

@section('title', 'Marcas | Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('crud-content')
    <x-admin.crud-header
        title="Marcas"
        description="Gestión detallada y administración de las marcas registradas"
        button-text="Registrar marca"
        button-target="#brand-modal"
    />

    <div class="card crud-table-card">
        <div class="card-body">
            <div class="crud-filters-panel">
                <div class="crud-filters" aria-label="Filtros de marcas">
                    <label class="crud-filter-field crud-filter-global-field">
                        <span>Buscar</span>
                        <input type="search" id="brand-filter-global" class="form-control"
                            placeholder="Buscar en todos los campos">
                    </label>
                    <label class="crud-filter-field">
                        <span>Estado</span>
                        <select id="brand-filter-status" class="form-select">
                            <option value="">Todos los estados</option>
                            <option value="1">Activa</option>
                            <option value="0">Inactiva</option>
                        </select>
                    </label>
                    <button type="button" id="brand-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <table id="brands-table" class="table crud-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Logo</th>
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

    @include('admin.brands.modal')
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            AdminCrud.initListing({
                table: '#brands-table',
                ajaxUrl: @json(route('admin.brands.index')),
                order: [[3, 'desc']],
                globalFilter: '#brand-filter-global',
                statusFilter: { input: '#brand-filter-status', column: 5 },
                clearButton: '#brand-filter-clear',
                language: {
                    emptyTable: 'No hay marcas registradas',
                    infoEmpty: 'Mostrando 0 a 0 de 0 marcas',
                    infoFiltered: '(filtrado de _MAX_ marcas)',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ marcas',
                    zeroRecords: 'No se encontraron marcas',
                },
                columns: [
                    {
                        data: 'logo_url', orderable: false, searchable: false,
                        render: (v, type, row) => v
                            ? `<img src="${AdminCrud.escapeAttr(v)}" alt="${AdminCrud.escapeAttr(row.name)}" class="crud-logo-thumb"
                                data-zoom-title="${AdminCrud.escapeAttr(row.name)}" title="Clic para ampliar">`
                            : `<span class="crud-logo-placeholder"><i class="bi bi-image"></i></span>`,
                    },
                    { data: 'name', render: window.jQuery.fn.dataTable.render.text() },
                    { data: 'description', render: (v) => v ? window.jQuery.fn.dataTable.render.text().display(v) : '—' },
                    { data: 'created_at_sort', render: (v, type, row) => type === 'display' ? row.created_at_full : v },
                    { data: 'updated_at_sort', render: (v, type, row) => type === 'display' ? row.updated_at_full : v },
                    {
                        data: 'status', orderable: false,
                        render: (v, type, row) => type === 'display'
                            ? AdminCrud.statusBadge(row, { 1: 'Activa', 0: 'Inactiva' })
                            : v,
                    },
                    {
                        data: null, orderable: false, searchable: false,
                        render: (row) => AdminCrud.actionsCell(row, {
                            modal: '#brand-modal',
                            editRoute: (id) => `{{ url('admin/brands') }}/${id}`,
                            toggleRoute: (id) => `{{ url('admin/brands') }}/${id}/status`,
                            deleteRoute: (id) => `{{ url('admin/brands') }}/${id}`,
                            deleteTitle: '¿Eliminar esta marca?',
                            entityLabel: (r) => r.name,
                            deactivateTitle: '¿Desactivar esta marca?',
                            activateTitle: '¿Activar esta marca?',
                            deactivateText: 'No aparecerá al registrar nuevos vehículos, pero se conserva en el historial.',
                            activateText: 'Volverá a estar disponible para nuevos vehículos.',
                        }),
                    },
                ],
            });
        });
    </script>
@stop
