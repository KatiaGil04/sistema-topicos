@extends('layouts.admin.crud')

@section('title', 'Asistencias | Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)
@section('plugins.Select2', true)

@section('crud-content')
    <x-admin.crud-header
        title="Control de Asistencias"
        description="Gestión y registro de las asistencias del personal"
        button-text="Registrar asistencia"
        button-target="#attendance-modal"
    />

    <div class="card crud-table-card">
        <div class="card-body">
            <div class="crud-filters-panel">
                <div class="crud-filters" aria-label="Filtros de asistencias">
                    <label class="crud-filter-field crud-filter-global-field">
                        <span>Buscar</span>
                        <input type="search" id="attendance-filter-global" class="form-control"
                            placeholder="Buscar en todos los campos (DNI, nombres, turno, notas...)">
                    </label>
                    <label class="crud-filter-field">
                        <span>Fecha inicio</span>
                        <input type="date" id="attendance-filter-start" class="form-control"
                            value="{{ now()->toDateString() }}">
                    </label>
                    <label class="crud-filter-field">
                        <span>Fecha fin</span>
                        <input type="date" id="attendance-filter-end" class="form-control"
                            value="{{ now()->toDateString() }}">
                    </label>
                    <label class="crud-filter-field">
                        <span>Estado</span>
                        <select id="attendance-filter-status" class="form-select">
                            <option value="">Todos los estados</option>
                            <option value="Presente">Presente</option>
                            <option value="Ausente">Ausente</option>
                        </select>
                    </label>
                    <button type="button" id="attendance-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <table id="attendance-table" class="table crud-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>DNI</th>
                            <th>Personal</th>
                            <th>Turno</th>
                            <th>Fecha</th>
                            <th>Hora</th>
                            <th>Tipo</th>
                            <th>Estado</th>
                            <th>Notas</th>
                            <th>Creación</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    @include('admin.attendances.modal')
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            const baseUrl = @json(route('admin.attendances.index'));
            const today = @json(now()->toDateString());
            const startInput = document.querySelector('#attendance-filter-start');
            const endInput = document.querySelector('#attendance-filter-end');

            const table = AdminCrud.initListing({
                table: '#attendance-table',
                ajaxUrl: `${baseUrl}?start_date=${encodeURIComponent(today)}&end_date=${encodeURIComponent(today)}`,
                order: [[3, 'desc'], [4, 'desc']], // Ordenar por fecha y hora descendente
                globalFilter: '#attendance-filter-global',
                statusFilter: { input: '#attendance-filter-status', column: 6 }, // Columna 6 es Estado
                clearButton: '#attendance-filter-clear',
                language: {
                    emptyTable: 'No hay asistencias registradas para el rango seleccionado',
                    infoEmpty: 'Mostrando 0 a 0 de 0 asistencias',
                    infoFiltered: '(filtrado de _MAX_ asistencias)',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ asistencias',
                    zeroRecords: 'No se encontraron registros de asistencias',
                },
                columns: [
                    { data: 'dni', render: window.jQuery.fn.dataTable.render.text() },
                    { 
                        data: 'personnel_name', 
                        render: (v) => v ? window.jQuery.fn.dataTable.render.text().display(v) : '—' 
                    },
                    { 
                        data: 'shift_name', 
                        render: (v) => v ? window.jQuery.fn.dataTable.render.text().display(v) : '—' 
                    },
                    { data: 'date', render: window.jQuery.fn.dataTable.render.text() },
                    { data: 'time', render: window.jQuery.fn.dataTable.render.text() },
                    {
                        data: 'type', orderable: false,
                        render: (v, type, row) => type === 'display'
                            ? `<span class="badge ${v === 1 ? 'bg-primary' : 'bg-info'}">${row.type_name}</span>`
                            : v,
                    },
                    {
                        data: 'status', orderable: false,
                        render: (v, type, row) => type === 'display'
                            ? `<span class="badge ${v === 1 ? 'bg-success' : 'bg-danger'}">${row.status_name}</span>`
                            : v,
                    },
                    { 
                        data: 'notes', 
                        render: (v) => v ? window.jQuery.fn.dataTable.render.text().display(v) : '—' 
                    },
                    { data: 'created_at', render: window.jQuery.fn.dataTable.render.text() },
                    {
                        data: null, class: 'crud-actions-cell', orderable: false, searchable: false,
                        render: (row) => AdminCrud.actionsCell(row, {
                            modal: '#attendance-modal',
                            editRoute: (id) => `{{ url('admin/attendances') }}/${id}`,
                            viewRoute: (id) => `{{ url('admin/attendances') }}/${id}`,
                            toggleRoute: (id) => null,
                            deleteRoute: (id) => `{{ url('admin/attendances') }}/${id}`,
                            deleteTitle: '¿Eliminar este registro de asistencia?',
                            entityLabel: (r) => `Asistencia de ${r.personnel_name} (${r.date} ${r.time})`,
                        }),
                    },
                ],
            });

            const syncConstraints = () => {
                if (!startInput || !endInput) return;
                if (startInput.value) {
                    endInput.min = startInput.value;
                } else {
                    endInput.removeAttribute('min');
                }
                if (endInput.value) {
                    startInput.max = endInput.value;
                } else {
                    startInput.removeAttribute('max');
                }
            };

            const reloadDates = () => {
                if (!table || !startInput || !endInput) return;

                // Validación para no permitir que fecha de inicio sea mayor que fecha fin
                if (startInput.value && endInput.value && startInput.value > endInput.value) {
                    endInput.value = startInput.value;
                }

                syncConstraints();

                const url = new URL(baseUrl, window.location.origin);
                if (startInput.value) url.searchParams.set('start_date', startInput.value);
                if (endInput.value) url.searchParams.set('end_date', endInput.value);

                table.ajax.url(url.toString()).load();
            };

            syncConstraints();

            startInput?.addEventListener('change', () => {
                if (startInput.value && endInput.value && startInput.value > endInput.value) {
                    endInput.value = startInput.value;
                }
                reloadDates();
            });

            endInput?.addEventListener('change', () => {
                if (startInput.value && endInput.value && endInput.value < startInput.value) {
                    startInput.value = endInput.value;
                }
                reloadDates();
            });

            document.querySelector('#attendance-filter-clear')?.addEventListener('click', () => {
                if (startInput) startInput.value = today;
                if (endInput) endInput.value = today;
                syncConstraints();
                const url = new URL(baseUrl, window.location.origin);
                url.searchParams.set('start_date', today);
                url.searchParams.set('end_date', today);
                if (table) {
                    table.ajax.url(url.toString()).load();
                }
            });
        });
    </script>
@stop