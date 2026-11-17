@extends('layouts.admin.crud')

@section('title', 'Vehículos | Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('crud-content')
    <x-admin.crud-header
        title="Vehículos"
        description="Administra la flota de vehículos del servicio de recolección"
        button-text="Registrar vehículo"
        button-target="#vehicle-modal"
    />

    <div class="card crud-table-card">
        <div class="card-body">
            <div class="crud-filters-panel">
                <div class="crud-filters" aria-label="Filtros de vehículos">
                    <label class="crud-filter-field crud-filter-global-field">
                        <span>Buscar</span>
                        <input type="search" id="veh-filter-global" class="form-control"
                            placeholder="Buscar por código, nombre o placa">
                    </label>
                    <label class="crud-filter-field">
                        <span>Tipo</span>
                        <select id="veh-filter-type" class="form-select">
                            <option value="">Todos los tipos</option>
                            @foreach ($types as $type)
                                <option value="{{ $type->name }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="crud-filter-field">
                        <span>Estado</span>
                        <select id="veh-filter-status" class="form-select">
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </label>
                    <button type="button" id="veh-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <table id="vehicles-table" class="table crud-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Imagen</th>
                            <th>Código</th>
                            <th>Nombre</th>
                            <th>Placa</th>
                            <th>Año</th>
                            <th>Tipo</th>
                            <th>Marca / Modelo</th>
                            <th>Color</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    @include('admin.vehicles.modal')
    @include('admin.vehicles.images-modal')
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            AdminCrud.initListing({
                table: '#vehicles-table',
                ajaxUrl: @json(route('admin.vehicles.index')),
                order: [[9, 'desc']],
                globalFilter: '#veh-filter-global',
                statusFilter: { input: '#veh-filter-status', column: 8 },
                extraFilters: [{ input: '#veh-filter-type', column: 5 }],
                clearButton: '#veh-filter-clear',
                language: {
                    emptyTable: 'No hay vehículos registrados',
                    infoEmpty: 'Mostrando 0 a 0 de 0 vehículos',
                    infoFiltered: '(filtrado de _MAX_ vehículos)',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ vehículos',
                    zeroRecords: 'No se encontraron vehículos',
                },
                columns: [
                    {
                        data: 'primary_image_url', orderable: false, searchable: false,
                        render: (v, type, row) => v
                            ? `<img src="${AdminCrud.escapeAttr(v)}" alt="${AdminCrud.escapeAttr(row.name)}" class="crud-logo-thumb"
                                data-zoom-title="${AdminCrud.escapeAttr(row.code + ' — ' + row.name)}"
                                data-zoom-gallery="${AdminCrud.escapeAttr(JSON.stringify(row.images.map((i) => i.url)))}"
                                title="Clic para ampliar">`
                            : `<span class="crud-logo-placeholder"><i class="bi bi-truck-front"></i></span>`,
                    },
                    { data: 'code', render: window.jQuery.fn.dataTable.render.text() },
                    { data: 'name', render: window.jQuery.fn.dataTable.render.text() },
                    { data: 'plate', render: window.jQuery.fn.dataTable.render.text() },
                    { data: 'year' },
                    { data: 'type_name', render: window.jQuery.fn.dataTable.render.text() },
                    {
                        data: null, orderable: false,
                        render: (row) => `${$('<div>').text(row.brand_name).html()}
                            <span class="crud-subtext">${$('<div>').text(row.model_name).html()}</span>`,
                    },
                    {
                        data: 'color_name', orderable: false,
                        render: (v, type, row) => `<span class="crud-color-swatch" style="background:${row.color_rgb || '#ccc'}"
                            title="${v}"></span> ${window.jQuery.fn.dataTable.render.text().display(v)}`,
                    },
                    {
                        data: 'status', orderable: false,
                        render: (v, type, row) => type === 'display'
                            ? AdminCrud.statusBadge(row, { 1: 'Activo', 0: 'Inactivo' })
                            : v,
                    },
                    {
                        data: null, orderable: false, searchable: false,
                        render: (row) => AdminCrud.actionsCell(row, {
                            modal: '#vehicle-modal',
                            editRoute: (id) => `{{ url('admin/vehicles') }}/${id}`,
                            toggleRoute: (id) => `{{ url('admin/vehicles') }}/${id}/status`,
                            deleteRoute: (id) => `{{ url('admin/vehicles') }}/${id}`,
                            deleteTitle: '¿Eliminar este vehículo?',
                            entityLabel: (r) => r.name,
                            deactivateTitle: '¿Desactivar este vehículo?',
                            activateTitle: '¿Activar este vehículo?',
                            deactivateText: 'No aparecerá disponible para programar, pero se conserva en el historial.',
                            activateText: 'Volverá a estar disponible para programar.',
                            extraActions: `
                                <button type="button" class="crud-action crud-action-images" data-bs-toggle="modal"
                                    data-bs-target="#vehicle-images-modal" data-vehicle-id="${row.id}"
                                    data-vehicle-label="${$('<div>').text(row.code + ' — ' + row.name).html()}"
                                    data-images='${JSON.stringify(row.images)}'
                                    title="Gestionar imágenes" aria-label="Gestionar imágenes de ${$('<div>').text(row.name).html()}">
                                    <i class="bi bi-images"></i>
                                </button>`,
                        }),
                    },
                ],
            });
        });
    </script>
@stop
