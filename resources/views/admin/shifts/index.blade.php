@extends('layouts.admin.crud')

@section('title', 'Turnos | Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('crud-content')
    <x-admin.crud-header
        title="Lista de Turnos"
        description="Gestión de los turnos que se utilizarán en las programaciones"
        button-text="Nuevo turno"
        button-target="#shift-modal"
    />

    <div class="card crud-table-card">
        <div class="card-body">
            <div class="crud-filters-panel">
                <div class="crud-filters" aria-label="Filtros de turnos">
                    <label class="crud-filter-field crud-filter-global-field">
                        <span>Buscar</span>
                        <input type="search" id="shift-filter-global" class="form-control"
                            placeholder="Buscar en todos los campos">
                    </label>
                    <label class="crud-filter-field">
                        <span>Estado</span>
                        <select id="shift-filter-status" class="form-select">
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </label>
                    <button type="button" id="shift-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <table id="shifts-table" class="table crud-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Hora Inicio</th>
                            <th>Hora Término</th>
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

    @include('admin.shifts.modal')
@stop

@section('js')
    <script>
        // Validación en el formulario: la hora de término debe ser mayor a la hora de inicio.
        (() => {
            const form = document.querySelector('#shift-modal form');
            const start = document.getElementById('shift-start-time');
            const end = document.getElementById('shift-end-time');
            const feedback = end.parentElement.querySelector('.invalid-feedback');

            const timesAreValid = () => {
                const invalid = start.value && end.value && end.value <= start.value;
                end.classList.toggle('is-invalid', Boolean(invalid));
                if (invalid) feedback.textContent = 'La hora de término debe ser mayor a la hora de inicio.';
                return !invalid;
            };

            start.addEventListener('change', timesAreValid);
            end.addEventListener('change', timesAreValid);

            // Se ejecuta antes del envío genérico de crud.js y lo detiene si las horas no son válidas.
            form.addEventListener('submit', (event) => {
                if (!timesAreValid()) {
                    event.preventDefault();
                    event.stopPropagation();
                    end.focus();
                }
            });
        })();

        window._AdminLTE_Ready(() => {
            AdminCrud.initListing({
                table: '#shifts-table',
                ajaxUrl: @json(route('admin.shifts.index')),
                order: [[4, 'desc']], // Fecha de creación descendente
                globalFilter: '#shift-filter-global',
                statusFilter: { input: '#shift-filter-status', column: 6 },
                clearButton: '#shift-filter-clear',
                language: {
                    emptyTable: 'No hay turnos registrados',
                    infoEmpty: 'Mostrando 0 a 0 de 0 turnos',
                    infoFiltered: '(filtrado de _MAX_ turnos)',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ turnos',
                    zeroRecords: 'No se encontraron turnos',
                },
                columns: [
                    { data: 'name', render: window.jQuery.fn.dataTable.render.text() },
                    { data: 'start_time', render: window.jQuery.fn.dataTable.render.text() },
                    { data: 'end_time', render: window.jQuery.fn.dataTable.render.text() },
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
                            modal: '#shift-modal',
                            editRoute: (id) => `{{ url('admin/shifts') }}/${id}`,
                            toggleRoute: (id) => `{{ url('admin/shifts') }}/${id}/status`,
                            deleteRoute: (id) => `{{ url('admin/shifts') }}/${id}`,
                            deleteTitle: '¿Eliminar este turno?',
                            entityLabel: (r) => r.name,
                            deactivateTitle: '¿Desactivar este turno?',
                            activateTitle: '¿Activar este turno?',
                            deactivateText: 'No estará disponible para nuevas programaciones ni asistencias.',
                            activateText: 'Volverá a estar disponible para programaciones y asistencias.',
                        }),
                    },
                ],
            });
        });
    </script>
@stop
