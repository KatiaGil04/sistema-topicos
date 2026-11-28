@extends('layouts.admin.crud')

@section('title', 'Lista de Motivos - Proyecto RSU')
@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('crud-content')
    <x-admin.crud-header
        title="Lista de Motivos"
        description="Muestra el listado de motivos registrados que serán asignados a los cambios en las programaciones"
        button-text="Nuevo Motivo"
        button-target="#change-reason-modal"
    />

    <div class="card crud-table-card">
        <div class="card-body">
            <div class="crud-filters-panel">
                <div class="crud-filters" aria-label="Filtros de motivos de cambio">
                    <label class="crud-filter-field crud-filter-global-field">
                        <span>Buscar</span>
                        <input type="search" id="reason-filter-global" class="form-control"
                            placeholder="Buscar por nombre o descripción...">
                    </label>
                    <button type="button" id="reason-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <table id="change-reasons-table" class="table crud-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Descripción</th>
                            <th>Fecha Creación</th>
                            <th>Fecha Actualización</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    @include('admin.change_reasons.modal')
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            const baseUrl = @json(route('admin.change-reasons.index'));
            const text = window.jQuery.fn.dataTable.render.text();

            AdminCrud.initListing({
                table: '#change-reasons-table',
                ajaxUrl: baseUrl,
                order: [[0, 'asc']],
                globalFilter: '#reason-filter-global',
                clearButton: '#reason-filter-clear',
                language: {
                    emptyTable: 'No hay motivos de cambio registrados',
                    zeroRecords: 'No se encontraron motivos',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ motivos',
                },
                columns: [
                    { data: 'name', render: text },
                    { data: 'description', render: text },
                    { data: 'created_at_sort', render: (value, type, row) => type === 'display' ? row.created_at_full : value },
                    { data: 'updated_at_sort', render: (value, type, row) => type === 'display' ? row.updated_at_full : value },
                    {
                        data: null, orderable: false, searchable: false,
                        render: (row) => AdminCrud.actionsCell(row, {
                            modal: '#change-reason-modal',
                            editRoute: (id) => `${baseUrl}/${id}`,
                            canToggle: () => false,
                            deleteRoute: (id) => `${baseUrl}/${id}`,
                            deleteTitle: '¿Eliminar este motivo?',
                            deleteText: 'Solo se puede eliminar si no se ha usado en ningún cambio de programación.',
                            entityLabel: (record) => record.name,
                        }),
                    },
                ],
            });
        });
    </script>
@stop
