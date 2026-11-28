@extends('layouts.admin.crud')

@section('title', 'Mantenimientos | Proyecto RSU')
@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('crud-content')
    @include('admin.maintenances.partials.breadcrumb', ['items' => ['Mantenimiento' => null]])

    <x-admin.crud-header title="Mantenimientos programados"
        description="Programa los mantenimientos de los vehículos y sus horarios"
        button-text="Nuevo mantenimiento" button-target="#maintenance-modal" />

    <div class="card crud-table-card">
        <div class="card-body">
            <div class="crud-data-panel">
                <table id="maintenances-table" class="table crud-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Fecha de inicio</th>
                            <th>Fecha de fin</th>
                            <th>Horarios</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    @include('admin.maintenances.modal')
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            const baseUrl = @json(route('admin.maintenances.index'));
            const csrf = @json(csrf_token());
            const esc = AdminCrud.escapeAttr;

            const actions = (row) => `
                <div class="crud-actions">
                    <a href="${baseUrl}/${row.id}/schedules" class="btn btn-sm btn-outline-primary maintenance-link">
                        <i class="bi bi-calendar-week"></i> Ver horarios
                    </a>
                    <button type="button" class="crud-action crud-action-edit" title="Editar"
                        data-bs-toggle="modal" data-bs-target="#maintenance-modal" data-crud-mode="edit"
                        data-record="${esc(JSON.stringify(row))}" data-action="${baseUrl}/${row.id}">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <form action="${baseUrl}/${row.id}" method="POST" class="d-inline"
                        data-confirm data-confirm-title="¿Eliminar este mantenimiento?"
                        data-confirm-text="Se eliminará de forma permanente." data-confirm-button="Sí, eliminar">
                        <input type="hidden" name="_token" value="${csrf}">
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="crud-action crud-action-delete" title="Eliminar">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>
                </div>`;

            AdminCrud.initListing({
                table: '#maintenances-table',
                ajaxUrl: baseUrl,
                order: [[1, 'desc']],
                language: { emptyTable: 'No hay mantenimientos registrados' },
                columns: [
                    { data: 'name', render: (value) => esc(value) },
                    { data: 'start_date', render: (value, type, row) => type === 'display' ? row.start_date_display : value },
                    { data: 'end_date', render: (value, type, row) => type === 'display' ? row.end_date_display : value },
                    { data: 'schedules_count', render: (value) => `<span class="badge rounded-pill text-bg-primary">${value} ${value === 1 ? 'horario' : 'horarios'}</span>` },
                    { data: null, orderable: false, render: (row) => actions(row) },
                ],
            });
        });
    </script>
@stop
