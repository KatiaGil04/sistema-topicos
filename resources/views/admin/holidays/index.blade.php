@extends('layouts.admin.crud')

@section('title', 'Feriados | Proyecto RSU')
@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('crud-content')
    <x-admin.crud-header title="Feriados"
        description="Administra los días feriados que afectan la programación de rutas"
        button-text="Registrar feriado" button-target="#holiday-modal">
        <x-slot:actions>
            <form method="POST" action="{{ route('admin.holidays.load-peru') }}"
                data-confirm data-confirm-title="¿Cargar feriados de Perú?"
                data-confirm-text="Se agregarán los feriados nacionales de {{ $year }}. Los registros existentes se conservarán."
                data-confirm-button="Sí, cargar">
                @csrf
                <button type="submit" class="crud-header__button">
                    <i class="bi bi-calendar-plus" aria-hidden="true"></i>
                    <span>Cargar feriados Perú</span>
                </button>
            </form>
        </x-slot:actions>
    </x-admin.crud-header>

    <div class="card crud-table-card">
        <div class="card-body">
            <div class="crud-filters-panel">
                <div class="crud-filters" aria-label="Filtros de feriados">
                    <label class="crud-filter-field crud-filter-global-field">
                        <span>Buscar</span>
                        <input type="search" id="holiday-filter-global" class="form-control" placeholder="Buscar por descripción">
                    </label>
                    <label class="crud-filter-field">
                        <span>Fecha inicio</span>
                        <input type="date" id="holiday-filter-start" class="form-control">
                    </label>
                    <label class="crud-filter-field">
                        <span>Fecha fin</span>
                        <input type="date" id="holiday-filter-end" class="form-control">
                    </label>
                    <label class="crud-filter-field">
                        <span>Estado</span>
                        <select id="holiday-filter-status" class="form-select">
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </label>
                    <button type="button" id="holiday-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <table id="holidays-table" class="table crud-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Fecha</th><th>Descripción</th><th>Estado</th><th>Día</th><th>Creación</th><th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    @include('admin.holidays.modal')
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            const baseUrl = @json(route('admin.holidays.index'));
            const table = AdminCrud.initListing({
                table: '#holidays-table',
                ajaxUrl: baseUrl,
                globalFilter: '#holiday-filter-global',
                statusFilter: { input: '#holiday-filter-status', column: 2 },
                clearButton: '#holiday-filter-clear',
                language: {
                    emptyTable: 'No hay feriados registrados',
                    zeroRecords: 'No se encontraron feriados',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ feriados',
                },
                columns: [
                    { data: 'date', render: (value, type, row) => type === 'display' ? row.date_display : value },
                    { data: 'description', render: window.jQuery.fn.dataTable.render.text() },
                    {
                        data: 'status', orderable: false,
                        render: (value, type, row) => type === 'display'
                            ? AdminCrud.statusBadge(row, { 1: 'Activo', 0: 'Inactivo' })
                            : value,
                    },
                    { data: 'day_name', render: window.jQuery.fn.dataTable.render.text() },
                    { data: 'created_at_sort', render: (value, type, row) => type === 'display' ? row.created_at_full : value },
                    {
                        data: null, orderable: false, searchable: false,
                        render: (row) => AdminCrud.actionsCell(row, {
                            modal: '#holiday-modal',
                            editRoute: (id) => `{{ url('admin/holidays') }}/${id}`,
                            toggleRoute: (id) => `{{ url('admin/holidays') }}/${id}/status`,
                            deleteRoute: (id) => `{{ url('admin/holidays') }}/${id}`,
                            deleteTitle: '¿Eliminar este feriado?',
                            deleteText: 'Se eliminará de forma permanente. Puedes desactivarlo para conservarlo sin afectar las validaciones.',
                            entityLabel: (record) => record.description,
                            deactivateText: 'Dejará de afectar las validaciones de programación.',
                            activateText: 'Volverá a afectar las validaciones de programación.',
                        }),
                    },
                ],
            });

            const start = document.querySelector('#holiday-filter-start');
            const end = document.querySelector('#holiday-filter-end');
            const reloadDates = () => {
                if (start.value && end.value && end.value < start.value) {
                    end.value = '';
                }
                end.min = start.value;
                const url = new URL(baseUrl);
                if (start.value) url.searchParams.set('start_date', start.value);
                if (end.value) url.searchParams.set('end_date', end.value);
                table.ajax.url(url.toString()).load();
            };

            start.addEventListener('change', reloadDates);
            end.addEventListener('change', reloadDates);
            document.querySelector('#holiday-filter-clear').addEventListener('click', () => {
                start.value = '';
                end.value = '';
                reloadDates();
            });
        });
    </script>
@stop
