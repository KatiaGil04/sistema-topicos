@extends('layouts.admin.crud')

@section('title', 'Feriados | Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)
@section('plugins.Sweetalert2', true)

@section('crud-content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h1 class="h3 mb-0 text-gray-800 fw-bold">
                <i class="bi bi-calendar-event me-2 text-primary"></i>Listado de Feriados
            </h1>
            <p class="text-muted mb-0 small">Muestra el listado de feriados registrados. Registre, edite, active/desactive o cargue los feriados oficiales.</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-success" id="btn-load-peru-holidays">
                <i class="bi bi-calendar2-check me-1"></i> Cargar Feriados Perú
            </button>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#holiday-modal">
                <i class="bi bi-plus-lg me-1"></i> Nuevo Feriado
            </button>
        </div>
    </div>

    {{-- Tarjetas métricas superiores --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card shadow-sm border-0 bg-primary text-white h-100">
                <div class="card-body d-flex align-items-center justify-content-between py-3">
                    <div>
                        <div class="display-6 fw-bold" id="metric-total">{{ $totalHolidays }}</div>
                        <div class="text-white-50 text-uppercase small fw-semibold">Total Feriados</div>
                    </div>
                    <i class="bi bi-calendar-range display-5 opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card shadow-sm border-0 bg-success text-white h-100">
                <div class="card-body d-flex align-items-center justify-content-between py-3">
                    <div>
                        <div class="display-6 fw-bold" id="metric-active">{{ $activeHolidays }}</div>
                        <div class="text-white-50 text-uppercase small fw-semibold">Feriados Activos</div>
                    </div>
                    <i class="bi bi-check-circle display-5 opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card shadow-sm border-0 bg-warning text-dark h-100">
                <div class="card-body d-flex align-items-center justify-content-between py-3">
                    <div>
                        <div class="display-6 fw-bold" id="metric-inactive">{{ $inactiveHolidays }}</div>
                        <div class="text-muted text-uppercase small fw-semibold">Feriados Inactivos</div>
                    </div>
                    <i class="bi bi-pause-circle display-5 opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card shadow-sm border-0 text-white h-100" style="background-color: #20c997;">
                <div class="card-body d-flex align-items-center justify-content-between py-3">
                    <div>
                        <div class="display-6 fw-bold">{{ $currentYear }}</div>
                        <div class="text-white-50 text-uppercase small fw-semibold">Año Actual</div>
                    </div>
                    <i class="bi bi-calendar-date display-5 opacity-50"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Filtros y Tabla --}}
    <div class="card crud-table-card shadow-sm border-0 mb-4">
        <div class="card-body">
            <div class="crud-filters-panel mb-3">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-3">
                        <label for="filter-start-date" class="form-label small fw-semibold mb-1">Fecha inicio</label>
                        <input type="date" id="filter-start-date" class="form-control form-control-sm">
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="filter-end-date" class="form-label small fw-semibold mb-1">Fecha fin</label>
                        <input type="date" id="filter-end-date" class="form-control form-control-sm">
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="filter-status" class="form-label small fw-semibold mb-1">Estado</label>
                        <select id="filter-status" class="form-select form-select-sm">
                            <option value="">Todos</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-3 d-flex gap-2">
                        <button type="button" id="btn-filter" class="btn btn-sm btn-primary flex-fill">
                            <i class="bi bi-search me-1"></i> Filtrar
                        </button>
                        <button type="button" id="btn-clear-filter" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Limpiar
                        </button>
                    </div>
                </div>
            </div>

            <div class="crud-data-panel">
                <table id="holidays-table" class="table crud-table table-hover align-middle" style="width:100%">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Descripción</th>
                            <th>Estado</th>
                            <th>Día</th>
                            <th>Creación</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    @include('admin.holidays.modal')

    {{-- Modal Confirmación Cargar Feriados Perú --}}
    <div class="modal fade" id="modal-confirm-load-peru" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content text-center p-4">
                <div class="mb-3">
                    <span class="rounded-circle bg-light d-inline-flex p-3 text-primary border border-2">
                        <i class="bi bi-question-lg display-4"></i>
                    </span>
                </div>
                <h3 class="fw-bold mb-2">¿Cargar feriados de Perú?</h3>
                <p class="text-muted mb-4">
                    Se cargarán los días feriados oficiales del Perú para el año actual ({{ $currentYear }}).
                </p>
                <div class="d-flex justify-content-center gap-3">
                    <button type="button" id="btn-do-load-peru" class="btn btn-primary px-4">
                        <i class="bi bi-check2 me-1"></i> Sí, cargar
                    </button>
                    <button type="button" class="btn btn-danger px-4" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            const tableElement = '#holidays-table';
            const loadUrl = @json(route('admin.holidays.load-peru'));

            const dataTable = $(tableElement).DataTable({
                processing: true,
                serverSide: false,
                ajax: {
                    url: @json(route('admin.holidays.index')),
                    data: function(d) {
                        d.start_date = $('#filter-start-date').val();
                        d.end_date = $('#filter-end-date').val();
                        d.status = $('#filter-status').val();
                    }
                },
                order: [[0, 'asc']],
                columns: [
                    {
                        data: 'date_formatted',
                        name: 'date',
                        render: function(data, type, row) {
                            return `<div class="fw-bold" style="color: var(--crud-text-strong);">${data}</div>`;
                        }
                    },
                    {
                        data: 'name',
                        name: 'name',
                        render: function(data, type, row) {
                            let badge = row.is_official ? '<span class="badge bg-secondary-subtle text-secondary-emphasis border ms-2">Oficial</span>' : '';
                            return `<span>${data}</span>${badge}`;
                        }
                    },
                    {
                        data: 'status',
                        name: 'status',
                        render: function(data, type, row) {
                            const isChecked = data === 1 ? 'checked' : '';
                            return `
                                <div class="form-check form-switch m-0">
                                    <input class="form-check-input holiday-toggle-status" type="checkbox"
                                        data-id="${row.id}" data-url="{{ url('admin/holidays') }}/${row.id}/toggle-status"
                                        ${isChecked}>
                                </div>
                            `;
                        }
                    },
                    {
                        data: 'day_name',
                        name: 'day_name',
                        render: function(data) {
                            return `<span class="badge bg-primary text-uppercase">${data}</span>`;
                        }
                    },
                    {
                        data: 'created_at',
                        name: 'created_at'
                    },
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        className: 'text-end',
                        render: function(data, type, row) {
                            const editData = JSON.stringify({
                                date: row.date,
                                name: row.name,
                                status: row.status
                            }).replace(/"/g, '&quot;');

                            return `
                                <button type="button" class="btn btn-sm btn-warning me-1"
                                    data-bs-toggle="modal" data-bs-target="#holiday-modal"
                                    data-crud-mode="edit"
                                    data-action="{{ url('admin/holidays') }}/${row.id}"
                                    data-record="${editData}">
                                    <i class="bi bi-pencil-fill"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-danger holiday-btn-delete"
                                    data-id="${row.id}" data-name="${row.name}">
                                    <i class="bi bi-trash-fill"></i>
                                </button>
                            `;
                        }
                    }
                ],
                language: {
                    url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
                }
            });

            $('#btn-filter').on('click', function() {
                dataTable.ajax.reload();
            });

            $('#btn-clear-filter').on('click', function() {
                $('#filter-start-date').val('');
                $('#filter-end-date').val('');
                $('#filter-status').val('');
                dataTable.ajax.reload();
            });

            // Toggle switch de estado
            $(document).on('change', '.holiday-toggle-status', function() {
                const url = $(this).data('url');
                const checkbox = $(this);
                const originalState = !checkbox.prop('checked');

                $.ajax({
                    url: url,
                    type: 'PATCH',
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function(res) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Actualizado',
                            text: res.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                        dataTable.ajax.reload(null, false);
                    },
                    error: function() {
                        checkbox.prop('checked', originalState);
                        Swal.fire('Error', 'No se pudo cambiar el estado del feriado.', 'error');
                    }
                });
            });

            // Eliminar feriado
            $(document).on('click', '.holiday-btn-delete', function() {
                const id = $(this).data('id');
                const name = $(this).data('name');

                Swal.fire({
                    title: '¿Eliminar feriado?',
                    text: `Se eliminará el feriado "${name}".`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: `{{ url('admin/holidays') }}/${id}`,
                            type: 'DELETE',
                            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                            success: function(res) {
                                Swal.fire('Eliminado', res.message, 'success');
                                dataTable.ajax.reload();
                            },
                            error: function() {
                                Swal.fire('Error', 'No se pudo eliminar el feriado.', 'error');
                            }
                        });
                    }
                });
            });

            // Cargar Feriados Perú
            $('#btn-load-peru-holidays').on('click', function() {
                $('#modal-confirm-load-peru').modal('show');
            });

            $('#btn-do-load-peru').on('click', function() {
                const btn = $(this);
                btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Cargando...');

                $.ajax({
                    url: loadUrl,
                    type: 'POST',
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    data: { year: {{ $currentYear }} },
                    success: function(res) {
                        $('#modal-confirm-load-peru').modal('hide');
                        btn.prop('disabled', false).html('<i class="bi bi-check2 me-1"></i> Sí, cargar');
                        Swal.fire('Proceso exitoso', res.message, 'success');
                        dataTable.ajax.reload();
                    },
                    error: function() {
                        btn.prop('disabled', false).html('<i class="bi bi-check2 me-1"></i> Sí, cargar');
                        Swal.fire('Error', 'No se pudieron cargar los feriados.', 'error');
                    }
                });
            });

            // Actualizar tabla al guardar desde el modal
            $('#holiday-modal').on('crud:saved', function() {
                dataTable.ajax.reload();
            });
        });
    </script>
@stop
