@extends('layouts.admin.crud')

@section('title', 'Tipos de Personal | Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('crud-content')
    <x-admin.crud-header
        title="Tipos de Personal"
        description="Gestión detallada y administración de los tipos de personal registrados"
        button-text="Registrar tipo de personal"
        button-target="#personnel-type-modal"
    />

    <div class="card crud-table-card">
        <div class="card-body">
            <div class="crud-filters-panel">
                <div class="crud-filters" aria-label="Filtros de tipos de personal">
                    <label class="crud-filter-field crud-filter-global-field">
                        <span>Buscar</span>
                        <input type="search" id="personnel-type-filter-global" class="form-control"
                            placeholder="Buscar en todos los campos">
                    </label>
                    <label class="crud-filter-field">
                        <span>Estado</span>
                        <select id="personnel-type-filter-status" class="form-select">
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </label>
                    <button type="button" id="personnel-type-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <table id="personnel-types-table" class="table crud-table" style="width:100%">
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

    @include('admin.personnel-types.modal')
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            AdminCrud.initListing({
                table: '#personnel-types-table',
                ajaxUrl: @json(route('admin.personnel-types.index')),
                order: [[2, 'desc']], // Ordenar por fecha de creación descendente
                globalFilter: '#personnel-type-filter-global',
                statusFilter: { input: '#personnel-type-filter-status', column: 4 }, // Columna 4 es Estado
                clearButton: '#personnel-type-filter-clear',
                language: {
                    emptyTable: 'No hay tipos de personal registrados',
                    infoEmpty: 'Mostrando 0 a 0 de 0 tipos de personal',
                    infoFiltered: '(filtrado de _MAX_ tipos de personal)',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ tipos de personal',
                    zeroRecords: 'No se encontraron tipos de personal',
                },
                columns: [
                    {
                        data: 'name',
                        render: (v, type, row) => {
                            const text = window.jQuery.fn.dataTable.render.text().display(v);
                            return type === 'display' && row.is_protected
                                ? `${text} <i class="bi bi-lock-fill" title="Protegido: solo se modifica desde base de datos"></i>`
                                : text;
                        },
                    },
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
                            modal: '#personnel-type-modal',
                            canEdit: (r) => !r.is_protected,
                            canToggle: (r) => !r.is_protected,
                            canDelete: (r) => !r.is_protected,
                            editRoute: (id) => `{{ url('admin/personnel-types') }}/${id}`,
                            toggleRoute: (id) => `{{ url('admin/personnel-types') }}/${id}/status`,
                            deleteRoute: (id) => `{{ url('admin/personnel-types') }}/${id}`,
                            deleteTitle: '¿Eliminar este tipo de personal?',
                            entityLabel: (r) => r.name,
                            deactivateTitle: '¿Desactivar este tipo de personal?',
                            activateTitle: '¿Activar este tipo de personal?',
                            deactivateText: 'No aparecerá para nuevo personal, pero se conserva en el historial.',
                            activateText: 'Volverá a estar disponible para nuevo personal.',
                        }),
                    },
                ],
            });
        });
    </script>
@stop