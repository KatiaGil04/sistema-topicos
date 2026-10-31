@extends('layouts.admin.crud')

@section('title', 'Tipos de Contrato | Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('crud-content')
    <x-admin.crud-header
        title="Tipos de Contrato"
        description="Gestión detallada y administración de los tipos de contrato registrados"
        button-text="Registrar tipo de contrato"
        button-target="#contract-type-modal"
    />

    <div class="card crud-table-card">
        <div class="card-body">
            <div class="crud-filters-panel">
                <div class="crud-filters" aria-label="Filtros de tipos de contrato">
                    <label class="crud-filter-field crud-filter-global-field">
                        <span>Buscar</span>
                        <input type="search" id="contract-type-filter-global" class="form-control"
                            placeholder="Buscar en todos los campos">
                    </label>
                    <label class="crud-filter-field">
                        <span>Estado</span>
                        <select id="contract-type-filter-status" class="form-select">
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </label>
                    <button type="button" id="contract-type-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <table id="contract-types-table" class="table crud-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Descripción</th>
                            <th>Exige Fecha Fin</th>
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

    @include('admin.contract-types.modal')
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            AdminCrud.initListing({
                table: '#contract-types-table',
                ajaxUrl: @json(route('admin.contract-types.index')),
                order: [[3, 'desc']], // Ordenar por fecha de creación descendente (columna índice 3)
                globalFilter: '#contract-type-filter-global',
                statusFilter: { input: '#contract-type-filter-status', column: 5 }, // Columna 5 es Estado
                clearButton: '#contract-type-filter-clear',
                language: {
                    emptyTable: 'No hay tipos de contrato registrados',
                    infoEmpty: 'Mostrando 0 a 0 de 0 tipos de contrato',
                    infoFiltered: '(filtrado de _MAX_ tipos de contrato)',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ tipos de contrato',
                    zeroRecords: 'No se encontraron tipos de contrato',
                },
                columns: [
                    { data: 'name', render: window.jQuery.fn.dataTable.render.text() },
                    { data: 'description', render: (v) => v ? window.jQuery.fn.dataTable.render.text().display(v) : '—' },
                    { 
                        data: 'has_end_date', 
                        render: (v) => v 
                            ? '<span class="badge bg-info text-dark">Sí</span>' 
                            : '<span class="badge bg-secondary">No</span>' 
                    },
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
                            modal: '#contract-type-modal',
                            editRoute: (id) => `{{ url('admin/contract-types') }}/${id}`,
                            toggleRoute: (id) => `{{ url('admin/contract-types') }}/${id}/status`,
                            deleteRoute: (id) => `{{ url('admin/contract-types') }}/${id}`,
                            deleteTitle: '¿Eliminar este tipo de contrato?',
                            entityLabel: (r) => r.name,
                            deactivateTitle: '¿Desactivar este tipo de contrato?',
                            activateTitle: '¿Activar este tipo de contrato?',
                            deactivateText: 'No aparecerá para nuevos contratos, pero se conserva en el historial.',
                            activateText: 'Volverá a estar disponible para nuevos contratos.',
                        }),
                    },
                ],
            });
        });
    </script>
@stop