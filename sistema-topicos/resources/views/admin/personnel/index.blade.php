@extends('layouts.admin.crud')

@section('title', 'Personal | Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('crud-content')
    <x-admin.crud-header
        title="Personal"
        description="Gestión detallada y administración del personal registrado"
        button-text="Registrar personal"
        button-target="#personnel-modal"
    />

    <div class="card crud-table-card">
        <div class="card-body">
            <div class="crud-filters-panel">
                <div class="crud-filters" aria-label="Filtros de personal">
                    <label class="crud-filter-field crud-filter-global-field">
                        <span>Buscar</span>
                        <input type="search" id="personnel-filter-global" class="form-control"
                            placeholder="Buscar en todos los campos (DNI, nombres, email...)">
                    </label>
                    <label class="crud-filter-field">
                        <span>Estado</span>
                        <select id="personnel-filter-status" class="form-select">
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </label>
                    <button type="button" id="personnel-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <table id="personnel-table" class="table crud-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>DNI</th>
                            <th>Nombres y Apellidos</th>
                            <th>Tipo</th>
                            <th>Teléfono</th>
                            <th>Email</th>
                            <th>Creación</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    @include('admin.personnel.modal')
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            AdminCrud.initListing({
                table: '#personnel-table',
                ajaxUrl: @json(route('admin.personnel.index')),
                order: [[6, 'desc']], // Ordenar por fecha de creación descendente
                globalFilter: '#personnel-filter-global',
                statusFilter: { input: '#personnel-filter-status', column: 7 }, // Columna 7 es Estado
                clearButton: '#personnel-filter-clear',
                language: {
                    emptyTable: 'No hay personal registrado',
                    infoEmpty: 'Mostrando 0 a 0 de 0 personal',
                    infoFiltered: '(filtrado de _MAX_ personal)',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ personal',
                    zeroRecords: 'No se encontraron registros de personal',
                },
                columns: [
                    {
                        data: 'photo_url', orderable: false, searchable: false,
                        render: (v, type, row) => v
                            ? `<img src="${AdminCrud.escapeAttr(v)}" alt="${AdminCrud.escapeAttr(row.first_name)}" class="crud-logo-thumb"
                                data-zoom-title="${AdminCrud.escapeAttr(row.first_name + ' ' + row.last_name)}" title="Clic para ampliar">`
                            : `<span class="crud-logo-placeholder"><i class="bi bi-person"></i></span>`,
                    },
                    { data: 'dni', render: window.jQuery.fn.dataTable.render.text() },
                    { 
                        data: null, 
                        render: (v, type, row) => window.jQuery.fn.dataTable.render.text().display(`${row.first_name} ${row.last_name}`) 
                    },
                    { 
                        data: 'personnel_type.name', 
                        defaultContent: '—',
                        render: (v) => v ? window.jQuery.fn.dataTable.render.text().display(v) : '—' 
                    },
                    { data: 'phone', render: (v) => v ? window.jQuery.fn.dataTable.render.text().display(v) : '—' },
                    { data: 'email', render: window.jQuery.fn.dataTable.render.text() },
                    { data: 'created_at_sort', render: (v, type, row) => type === 'display' ? row.created_at_full : v },
                    {
                        data: 'status', orderable: false,
                        render: (v, type, row) => type === 'display'
                            ? AdminCrud.statusBadge(row, { 1: 'Activo', 0: 'Inactivo' })
                            : v,
                    },
                    {
                        data: null, orderable: false, searchable: false,
                        render: (row) => AdminCrud.actionsCell(row, {
                            modal: '#personnel-modal',
                            editRoute: (id) => `{{ url('admin/personnel') }}/${id}`,
                            toggleRoute: (id) => `{{ url('admin/personnel') }}/${id}/status`,
                            deleteRoute: (id) => `{{ url('admin/personnel') }}/${id}`,
                            deleteTitle: '¿Eliminar este registro de personal?',
                            entityLabel: (r) => `${r.first_name} ${r.last_name}`,
                            deactivateTitle: '¿Desactivar este personal?',
                            activateTitle: '¿Activar este personal?',
                            deactivateText: 'No aparecerá disponible en el sistema, pero se conserva en el historial.',
                            activateText: 'Volverá a estar activo en el sistema.',
                        }),
                    },
                ],
            });
        });
    </script>
@stop