@extends('layouts.admin.crud')

@section('title', 'Programaciones | Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)
@section('plugins.DatatablesButtons', true)
@section('plugins.Sweetalert2', true)

@section('css')
    @parent
    <link rel="stylesheet" href="{{ asset('css/admin/crud-schedules.css') }}?v={{ filemtime(public_path('css/admin/crud-schedules.css')) }}">
    <style>
        .dt-buttons .btn {
            font-size: 0.8rem;
            padding: 0.25rem 0.65rem;
            border-radius: 0.35rem;
        }
    </style>
@stop

@section('crud-content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold schedule-page-title mb-1">
                <i class="bi bi-calendar-check me-2 text-primary"></i>Lista de Programaciones Diarias
            </h1>
            <p class="schedule-text-muted small mb-0">
                Consulta general de servicios diarios, historial de asignaciones y actualización de tripulación o vehículos
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @can('scheduling.create')
                <a href="{{ route('admin.schedules.create') }}" class="btn btn-success d-inline-flex align-items-center shadow-sm">
                    <i class="bi bi-calendar-plus me-2"></i>
                    <span class="fw-bold">Nueva Programación</span>
                </a>
                <a href="{{ route('admin.schedules.massive') }}" class="btn btn-primary d-inline-flex align-items-center shadow-sm">
                    <i class="bi bi-calendar2-range me-2"></i>
                    <span class="fw-bold">Programación Masiva</span>
                </a>
            @endcan
        </div>
    </div>

    <div class="card crud-table-card shadow-sm border-0 mb-4">
        <div class="card-body">
            {{-- Filtros avanzados --}}
            <div class="crud-filters-panel mb-3">
                <div class="crud-filters" aria-label="Filtros de programaciones">
                    <label class="crud-filter-field">
                        <span>Desde</span>
                        <input type="date" id="filter-start-date" class="form-control form-control-sm">
                    </label>
                    <label class="crud-filter-field">
                        <span>Hasta</span>
                        <input type="date" id="filter-end-date" class="form-control form-control-sm">
                    </label>
                    <label class="crud-filter-field">
                        <span>Turno</span>
                        <select id="filter-shift" class="form-select form-select-sm">
                            <option value="">Todos los turnos</option>
                            @foreach ($shifts as $s)
                                <option value="{{ $s->name }}">{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="crud-filter-field">
                        <span>Estado</span>
                        <select id="filter-status" class="form-select form-select-sm">
                            <option value="">Todos los estados</option>
                            @foreach ($statuses as $val => $lbl)
                                <option value="{{ $val }}">{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="crud-filter-field">
                        <span>Zona</span>
                        <select id="filter-zone" class="form-select form-select-sm">
                            <option value="">Todas las zonas</option>
                            @foreach ($zones as $z)
                                <option value="{{ $z->name }}">{{ $z->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button type="button" id="btn-clear-filters" class="btn btn-outline-secondary btn-sm crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            {{-- Tabla con botones de exportación (Excel, PDF, Imprimir, Columnas) --}}
            <div class="crud-data-panel">
                <table id="schedules-table" class="table crud-table table-hover align-middle" style="width:100%">
                    <thead>
                        <tr>
                            <th>FECHA</th>
                            <th>ESTADO</th>
                            <th>ZONA</th>
                            <th>TURNOS</th>
                            <th>VEHÍCULO</th>
                            <th>CONDUCTOR</th>
                            <th>AYUDANTES</th>
                            <th class="text-end">ACCIONES</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    @include('admin.schedules.modal_modify')
    @include('admin.schedules.modal_details')
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            let activeOperationId = null;
            let stagedChanges = [];
            let currentOperationData = null;

            // Inicializar DataTable
            const dataTable = $('#schedules-table').DataTable({
                processing: true,
                serverSide: false,
                ajax: {
                    url: @json(route('admin.schedules.index')),
                    data: function(d) {
                        d.start_date = $('#filter-start-date').val();
                        d.end_date = $('#filter-end-date').val();
                        d.shift = $('#filter-shift').val();
                        d.status = $('#filter-status').val();
                        d.zone = $('#filter-zone').val();
                    }
                },
                dom: '<"d-flex flex-wrap justify-content-between align-items-center mb-3"Bf>rt<"d-flex flex-wrap justify-content-between align-items-center mt-3"ip>',
                buttons: [
                    {
                        extend: 'excelHtml5',
                        text: '<i class="bi bi-file-earmark-excel me-1 text-success"></i> Excel',
                        className: 'btn btn-dt-export me-1',
                        exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6] }
                    },
                    {
                        extend: 'pdfHtml5',
                        text: '<i class="bi bi-file-earmark-pdf me-1 text-danger"></i> PDF',
                        className: 'btn btn-dt-export me-1',
                        exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6] }
                    },
                    {
                        extend: 'print',
                        text: '<i class="bi bi-printer me-1 text-primary"></i> Imprimir',
                        className: 'btn btn-dt-export me-1',
                        exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6] }
                    },
                    {
                        extend: 'colvis',
                        text: '<i class="bi bi-columns-gap me-1 text-secondary"></i> Columnas',
                        className: 'btn btn-dt-export'
                    }
                ],
                order: [[0, 'desc']],
                columns: [
                    {
                        data: 'date',
                        name: 'date',
                        render: function(data, type, row) {
                            if (type === 'sort' || type === 'type') {
                                return row.date_sort;
                            }
                            return `<span class="fw-bold schedule-text-strong">${data}</span>`;
                        }
                    },
                    {
                        data: 'status_badge',
                        name: 'status'
                    },
                    {
                        data: 'zone',
                        name: 'zone',
                        render: data => `<span class="fw-semibold schedule-text-strong">${data}</span>`
                    },
                    {
                        data: 'shift',
                        name: 'shift',
                        render: data => `<span class="badge bg-secondary-subtle text-secondary-emphasis border px-2">${data}</span>`
                    },
                    {
                        data: 'vehicle',
                        name: 'vehicle',
                        render: data => `<small class="fw-medium schedule-text-strong">${data}</small>`
                    },
                    {
                        data: 'driver',
                        name: 'driver',
                        render: data => `<small class="fw-semibold text-primary">${data}</small>`
                    },
                    {
                        data: 'assistants',
                        name: 'assistants',
                        render: data => `<small class="schedule-text-muted">${data}</small>`
                    },
                    {
                        data: 'actions',
                        name: 'actions',
                        orderable: false,
                        searchable: false,
                        className: 'text-end'
                    }
                ],
                language: {
                    search: "Buscar:",
                    lengthMenu: "Mostrar _MENU_ registros por página",
                    zeroRecords: "No se encontraron programaciones que coincidan",
                    info: "Mostrando _START_ a _END_ de _TOTAL_ programaciones",
                    infoEmpty: "Mostrando 0 a 0 de 0 programaciones",
                    infoFiltered: "(filtrado de _MAX_ registros totales)",
                    paginate: {
                        first: "Primero",
                        last: "Último",
                        next: "Siguiente",
                        previous: "Anterior"
                    }
                }
            });

            // Recargar tabla al cambiar filtros
            $('#filter-start-date, #filter-end-date, #filter-shift, #filter-status, #filter-zone').on('change', () => {
                dataTable.ajax.reload();
            });

            $('#btn-clear-filters').on('click', () => {
                $('#filter-start-date').val('');
                $('#filter-end-date').val('');
                $('#filter-shift').val('');
                $('#filter-status').val('');
                $('#filter-zone').val('');
                dataTable.ajax.reload();
            });

            // -------------------------------------------------------------------------
            // 3. DETALLES DEL GRUPO (Modal)
            // -------------------------------------------------------------------------
            $(document).on('click', '.btn-view-group', function() {
                const opId = $(this).data('id');
                const modal = $('#group-details-modal');

                $('#det-crews-body').html('<tr><td colspan="2" class="text-center py-3 text-muted">Cargando personal asignado...</td></tr>');
                $('#det-history-body').html('<tr><td colspan="5" class="text-center py-4 text-muted">Cargando historial de cambios...</td></tr>');

                $.ajax({
                    url: `{{ url('admin/schedules') }}/${opId}/group-details`,
                    type: 'GET',
                    success: function(res) {
                        $('#det-group-title').text(res.operation.group_name || 'Grupo Operativo');
                        $('#det-op-code').text(res.operation.code);
                        $('#det-op-date').text(res.operation.date);
                        $('#det-op-zone-shift').text(`${res.operation.zone} - ${res.operation.shift}`);
                        if (res.operation.detail_url) {
                            $('#det-op-full-link').attr('href', res.operation.detail_url);
                        }

                        const statusBadge = res.operation.status === 'REPROGRAMADO'
                            ? '<span class="badge bg-warning text-dark"><i class="bi bi-arrow-repeat me-1"></i>Reprogramado</span>'
                            : (res.operation.status === 'PROGRAMADA'
                                ? '<span class="badge bg-primary"><i class="bi bi-calendar-check me-1"></i>Programado</span>'
                                : `<span class="badge bg-secondary">${res.operation.status}</span>`);
                        $('#det-op-status').html(statusBadge);

                        // Tripulación asignada
                        if (res.crews && res.crews.length > 0) {
                            let crewsHtml = '';
                            res.crews.forEach(c => {
                                const roleBadge = c.role.toLowerCase().includes('conductor')
                                    ? '<span class="badge bg-primary px-3 py-1"><i class="bi bi-person-badge me-1"></i>Conductor</span>'
                                    : '<span class="badge bg-success px-3 py-1"><i class="bi bi-person-check me-1"></i>Ayudante</span>';
                                crewsHtml += `
                                    <tr>
                                        <td>${roleBadge}</td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <i class="bi bi-person-circle fs-5 me-2 text-secondary"></i>
                                                <div>
                                                    <span class="fw-bold schedule-text-strong">${c.person_name}</span>
                                                    ${c.dni ? `<span class="schedule-text-muted small ms-2">(DNI: ${c.dni})</span>` : ''}
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                `;
                            });
                            $('#det-crews-body').html(crewsHtml);
                        } else {
                            $('#det-crews-body').html('<tr><td colspan="2" class="text-center py-3 schedule-text-muted">No hay tripulación registrada.</td></tr>');
                        }

                        // Historial de cambios
                        if (res.history && res.history.length > 0) {
                            $('#det-history-count').text(`${res.history.length} cambios`);
                            let historyHtml = '';
                            res.history.forEach(h => {
                                let typeBadge = '';
                                if (h.type === 'Turno' || h.type === 'turno') {
                                    typeBadge = '<span class="badge badge-change-turno px-2 py-1"><i class="bi bi-clock me-1"></i>Turno</span>';
                                } else if (h.type === 'Fecha' || h.type === 'fecha') {
                                    typeBadge = '<span class="badge px-2 py-1 text-white" style="background-color: #8b5cf6;"><i class="bi bi-calendar-event me-1"></i>Fecha</span>';
                                } else if (h.type === 'Vehículo' || h.type === 'vehiculo') {
                                    typeBadge = '<span class="badge badge-change-vehiculo px-2 py-1"><i class="bi bi-truck me-1"></i>Vehículo</span>';
                                } else {
                                    typeBadge = '<span class="badge badge-change-personal px-2 py-1"><i class="bi bi-people me-1"></i>Personal</span>';
                                }

                                const descText = h.description ? `<br><small class="schedule-text-muted fst-italic">${h.description}</small>` : '';
                                const dateTransition = (h.previous_date || h.new_date)
                                    ? `<div class="small text-muted mt-1"><i class="bi bi-calendar-range me-1"></i>Fecha prog.: <strong class="text-danger">${h.previous_date || '—'}</strong> <i class="bi bi-arrow-right mx-1"></i> <strong class="text-success">${h.new_date || '—'}</strong></div>`
                                    : '';

                                historyHtml += `
                                    <tr>
                                        <td class="small fw-semibold text-secondary">${h.date}</td>
                                        <td>${typeBadge}</td>
                                        <td><span class="text-danger small fw-medium"><i class="bi bi-x me-1"></i>${h.outgoing}</span></td>
                                        <td><span class="text-success small fw-bold"><i class="bi bi-check me-1"></i>${h.incoming}</span></td>
                                        <td class="small">
                                            <span class="fw-semibold schedule-text-strong">${h.reason}</span>
                                            ${descText}
                                            ${dateTransition}
                                        </td>
                                    </tr>
                                `;
                            });
                            $('#det-history-body').html(historyHtml);
                        } else {
                            $('#det-history-count').text('0 cambios');
                            $('#det-history-body').html('<tr><td colspan="5" class="text-center py-4 text-muted"><i class="bi bi-info-circle me-1"></i> No se registran modificaciones para esta programación.</td></tr>');
                        }

                        modal.modal('show');
                    },
                    error: function() {
                        Swal.fire('Error', 'No se pudieron cargar los detalles del grupo.', 'error');
                    }
                });
            });

            // -------------------------------------------------------------------------
            // ELIMINAR PROGRAMACIÓN (Avance 04) — solo si aún no inició
            // -------------------------------------------------------------------------
            $(document).on('click', '.btn-delete-schedule', function() {
                const id = $(this).data('id');
                const code = $(this).data('code');

                Swal.fire({
                    title: '¿Eliminar programación?',
                    text: `Se eliminará la programación ${code} y su tripulación. Esta acción no se puede deshacer.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (!result.isConfirmed) return;

                    $.ajax({
                        url: `{{ url('admin/schedules') }}/${id}`,
                        type: 'POST',
                        data: { _token: '{{ csrf_token() }}', _method: 'DELETE' },
                        headers: { 'Accept': 'application/json' },
                        success: function(res) {
                            Swal.fire('Eliminada', res.message, 'success');
                            dataTable.ajax.reload(null, false);
                        },
                        error: function(xhr) {
                            const msg = xhr.responseJSON?.message || 'No se pudo eliminar la programación.';
                            Swal.fire(xhr.status === 422 ? 'No permitido' : 'Error', msg, xhr.status === 422 ? 'warning' : 'error');
                        }
                    });
                });
            });

            // -------------------------------------------------------------------------
            // FINALIZAR PROGRAMACIÓN EN RECORRIDO (Avance 04)
            // -------------------------------------------------------------------------
            $(document).on('click', '.btn-finish-schedule', function() {
                const url = $(this).data('url');
                const code = $(this).data('code');

                Swal.fire({
                    title: '¿Finalizar programación?',
                    text: `Se dará por terminado el recorrido de ${code}. Después ya no se podrá modificar.`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, finalizar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (!result.isConfirmed) return;
                    const form = $('<form>', { method: 'POST', action: url })
                        .append($('<input>', { type: 'hidden', name: '_token', value: '{{ csrf_token() }}' }));
                    $('body').append(form);
                    form.trigger('submit');
                });
            });

            // -------------------------------------------------------------------------
            // 2. MODIFICAR PROGRAMACIÓN (Modal)
            // -------------------------------------------------------------------------
            $(document).on('click', '.btn-modify-schedule', function() {
                activeOperationId = $(this).data('id');
                stagedChanges = [];
                renderStagedChanges();

                // Resetear campos
                $('#mod-new-date').val('');
                $('#mod-date-reason-preset').val('');
                $('#mod-date-reason-desc').val('');

                $('#mod-new-shift').val('');
                $('#mod-shift-reason-preset').val('');
                $('#mod-shift-reason-desc').val('');
                $('#feedback-shift-available').hide();

                $('#mod-new-vehicle').val('');
                $('#mod-vehicle-reason-preset').val('');
                $('#mod-vehicle-reason-desc').val('');
                $('#feedback-vehicle-available').hide();

                $('#mod-current-personnel').val('');
                $('#mod-new-personnel').val('');
                $('#mod-personnel-reason-preset').val('');
                $('#mod-personnel-reason-desc').val('');
                $('#feedback-personnel-available').hide();

                $.ajax({
                    url: `{{ url('admin/schedules') }}/${activeOperationId}/modify-data`,
                    type: 'GET',
                    success: function(res) {
                        currentOperationData = res;
                        $('#mod-display-code').text(res.operation.code);
                        $('#mod-display-date').text(res.operation.date);
                        $('#mod-current-date').val(res.operation.date);
                        $('#mod-new-date').val(res.operation.date_iso || '');
                        $('#mod-current-shift').val(res.operation.current_shift);
                        $('#mod-current-vehicle').val(res.operation.current_vehicle);

                        // Llenar select de turnos
                        let shiftOptions = '<option value="">Seleccione un nuevo turno</option>';
                        res.shifts.forEach(s => {
                            if (s.id !== res.operation.current_shift_id) {
                                shiftOptions += `<option value="${s.id}" data-display="${s.display}">${s.display}</option>`;
                            }
                        });
                        $('#mod-new-shift').html(shiftOptions);

                        // Llenar select de vehículos
                        let vehicleOptions = '<option value="">Seleccione un nuevo vehículo</option>';
                        res.vehicles.forEach(v => {
                            if (v.id !== res.operation.current_vehicle_id) {
                                vehicleOptions += `<option value="${v.id}" data-display="${v.display}">${v.display}</option>`;
                            }
                        });
                        $('#mod-new-vehicle').html(vehicleOptions);

                        // Llenar select de personal actual
                        let currentPersonnelOptions = '<option value="">Seleccione un personal de la tripulación</option>';
                        res.current_crews.forEach(c => {
                            currentPersonnelOptions += `<option value="${c.id}" data-name="${c.person_name}" data-role="${c.role}">${c.role}: ${c.person_name}</option>`;
                        });
                        $('#mod-current-personnel').html(currentPersonnelOptions);

                        // Llenar select de nuevo personal
                        let newPersonnelOptions = '<option value="">Buscar empleado disponible...</option>';
                        const allCandidates = [...res.drivers, ...res.assistants];
                        allCandidates.forEach(p => {
                            newPersonnelOptions += `<option value="${p.id}" data-name="${p.name}" data-role="${p.role}">${p.role}: ${p.name} (DNI: ${p.dni})</option>`;
                        });
                        $('#mod-new-personnel').html(newPersonnelOptions);

                        $('#modify-schedule-modal').modal('show');
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON?.message || 'No se pudieron cargar los datos de modificación.';
                        Swal.fire(xhr.status === 422 ? 'No permitido' : 'Error', msg, xhr.status === 422 ? 'warning' : 'error');
                    }
                });
            });

            // Feedback dinámico al seleccionar nuevo turno
            $('#mod-new-shift').on('change', function() {
                if ($(this).val()) {
                    $('#feedback-shift-available').fadeIn();
                } else {
                    $('#feedback-shift-available').fadeOut();
                }
            });

            // Feedback dinámico al seleccionar nuevo vehículo
            $('#mod-new-vehicle').on('change', function() {
                if ($(this).val()) {
                    $('#feedback-vehicle-available').fadeIn();
                } else {
                    $('#feedback-vehicle-available').fadeOut();
                }
            });

            // Feedback dinámico al seleccionar nuevo personal
            $('#mod-new-personnel').on('change', function() {
                if ($(this).val()) {
                    $('#feedback-personnel-available').fadeIn();
                } else {
                    $('#feedback-personnel-available').fadeOut();
                }
            });

            // 0. Agregar cambio de Fecha
            $('#btn-stage-date').on('click', function() {
                const newDateIso = $('#mod-new-date').val();
                const reasonPreset = $('#mod-date-reason-preset').val();
                const reasonDesc = $('#mod-date-reason-desc').val().trim();

                if (!newDateIso) {
                    Swal.fire('Atención', 'Debe seleccionar una nueva fecha.', 'warning');
                    return;
                }
                if (newDateIso === currentOperationData.operation.date_iso) {
                    Swal.fire('Atención', 'La nueva fecha debe ser distinta a la fecha actual.', 'warning');
                    return;
                }
                if (!reasonPreset) {
                    Swal.fire('Atención', 'Debe seleccionar un motivo predefinido para el cambio de fecha.', 'warning');
                    return;
                }

                const parts = newDateIso.split('-');
                const formattedNewDate = parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : newDateIso;

                stagedChanges = stagedChanges.filter(c => c.type !== 'Fecha');

                stagedChanges.push({
                    type: 'Fecha',
                    old_value: currentOperationData.operation.date,
                    new_id: newDateIso,
                    new_value: formattedNewDate,
                    reason: reasonPreset,
                    description: reasonDesc || reasonPreset
                });

                renderStagedChanges();
                $('#mod-date-reason-preset').val('');
                $('#mod-date-reason-desc').val('');
            });

            // 1. Agregar cambio de Turno
            $('#btn-stage-shift').on('click', function() {
                const newShiftId = $('#mod-new-shift').val();
                const newShiftText = $('#mod-new-shift option:selected').data('display') || $('#mod-new-shift option:selected').text();
                const reasonPreset = $('#mod-shift-reason-preset').val();
                const reasonDesc = $('#mod-shift-reason-desc').val().trim();

                if (!newShiftId) {
                    Swal.fire('Atención', 'Debe seleccionar un nuevo turno.', 'warning');
                    return;
                }
                if (!reasonPreset) {
                    Swal.fire('Atención', 'Debe seleccionar un motivo predefinido para el cambio de turno.', 'warning');
                    return;
                }

                // Eliminar cualquier cambio de turno previo en staged
                stagedChanges = stagedChanges.filter(c => c.type !== 'Turno');

                stagedChanges.push({
                    type: 'Turno',
                    old_value: currentOperationData.operation.current_shift,
                    new_id: newShiftId,
                    new_value: newShiftText,
                    reason: reasonPreset,
                    description: reasonDesc || reasonPreset
                });

                renderStagedChanges();
                $('#mod-new-shift').val('');
                $('#mod-shift-reason-preset').val('');
                $('#mod-shift-reason-desc').val('');
                $('#feedback-shift-available').hide();
            });

            // 2. Agregar cambio de Vehículo
            $('#btn-stage-vehicle').on('click', function() {
                const newVehId = $('#mod-new-vehicle').val();
                const newVehText = $('#mod-new-vehicle option:selected').data('display') || $('#mod-new-vehicle option:selected').text();
                const reasonPreset = $('#mod-vehicle-reason-preset').val();
                const reasonDesc = $('#mod-vehicle-reason-desc').val().trim();

                if (!newVehId) {
                    Swal.fire('Atención', 'Debe seleccionar un nuevo vehículo.', 'warning');
                    return;
                }
                if (!reasonPreset) {
                    Swal.fire('Atención', 'Debe seleccionar un motivo predefinido para el cambio de vehículo.', 'warning');
                    return;
                }

                stagedChanges = stagedChanges.filter(c => c.type !== 'Vehículo');

                stagedChanges.push({
                    type: 'Vehículo',
                    old_value: currentOperationData.operation.current_vehicle,
                    new_id: newVehId,
                    new_value: newVehText,
                    reason: reasonPreset,
                    description: reasonDesc || reasonPreset
                });

                renderStagedChanges();
                $('#mod-new-vehicle').val('');
                $('#mod-vehicle-reason-preset').val('');
                $('#mod-vehicle-reason-desc').val('');
                $('#feedback-vehicle-available').hide();
            });

            // 3. Agregar cambio de Personal
            $('#btn-stage-personnel').on('click', function() {
                const outgoingId = $('#mod-current-personnel').val();
                const outgoingName = $('#mod-current-personnel option:selected').data('name');
                const outgoingRole = $('#mod-current-personnel option:selected').data('role');

                const incomingId = $('#mod-new-personnel').val();
                const incomingName = $('#mod-new-personnel option:selected').data('name');
                const incomingRole = $('#mod-new-personnel option:selected').data('role');

                const reasonPreset = $('#mod-personnel-reason-preset').val();
                const reasonDesc = $('#mod-personnel-reason-desc').val().trim();

                if (!outgoingId) {
                    Swal.fire('Atención', 'Debe seleccionar el personal actual que será reemplazado.', 'warning');
                    return;
                }
                if (!incomingId) {
                    Swal.fire('Atención', 'Debe seleccionar el nuevo personal disponible.', 'warning');
                    return;
                }
                if (!reasonPreset) {
                    Swal.fire('Atención', 'Debe seleccionar un motivo predefinido para el cambio de personal.', 'warning');
                    return;
                }

                // Validar compatibilidad de rol
                if (outgoingRole && incomingRole && outgoingRole !== incomingRole) {
                    Swal.fire({
                        title: 'Diferencia de roles',
                        text: `Está reemplazando a un ${outgoingRole} con un ${incomingRole}. ¿Desea continuar?`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Sí, continuar',
                        cancelButtonText: 'Cancelar'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            addPersonnelChange();
                        }
                    });
                    return;
                }

                addPersonnelChange();

                function addPersonnelChange() {
                    stagedChanges = stagedChanges.filter(c => !(c.type === 'Personal' && c.old_value === outgoingName));

                    stagedChanges.push({
                        type: 'Personal',
                        old_value: outgoingName,
                        new_id: incomingId,
                        new_value: incomingName,
                        reason: reasonPreset,
                        description: reasonDesc || reasonPreset
                    });

                    renderStagedChanges();
                    $('#mod-current-personnel').val('');
                    $('#mod-new-personnel').val('');
                    $('#mod-personnel-reason-preset').val('');
                    $('#mod-personnel-reason-desc').val('');
                    $('#feedback-personnel-available').hide();
                }
            });

            // Renderizar tabla de cambios registrados
            function renderStagedChanges() {
                const tbody = $('#staged-changes-body');
                const saveBtn = $('#btn-save-schedule-modifications');
                const badge = $('#staged-count-badge');

                badge.text(`${stagedChanges.length} cambios pendientes`);

                if (stagedChanges.length === 0) {
                    tbody.html(`
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                <i class="bi bi-info-circle me-1"></i> No hay cambios registrados. Agregue cambios usando los botones superiores.
                            </td>
                        </tr>
                    `);
                    saveBtn.prop('disabled', true);
                    return;
                }

                saveBtn.prop('disabled', false);
                let rowsHtml = '';
                stagedChanges.forEach((c, idx) => {
                    let badgeClass = 'badge-change-turno';
                    if (c.type === 'Vehículo') badgeClass = 'badge-change-vehiculo';
                    if (c.type === 'Personal') badgeClass = 'badge-change-personal';

                    rowsHtml += `
                        <tr>
                            <td><span class="badge ${badgeClass} px-2 py-1">${c.type}</span></td>
                            <td><span class="text-danger small fw-medium"><i class="bi bi-arrow-left-circle me-1"></i>${c.old_value}</span></td>
                            <td><span class="text-success small fw-bold"><i class="bi bi-arrow-right-circle me-1"></i>${c.new_value}</span></td>
                            <td><span class="badge bg-secondary-subtle text-secondary-emphasis border">${c.reason}</span></td>
                            <td class="small text-muted">${c.description || '—'}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-danger btn-remove-staged" data-idx="${idx}" title="Eliminar cambio">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    `;
                });
                tbody.html(rowsHtml);
            }

            // Quitar cambio registrado
            $(document).on('click', '.btn-remove-staged', function() {
                const idx = $(this).data('idx');
                stagedChanges.splice(idx, 1);
                renderStagedChanges();
            });

            // Guardar cambios aplicados
            $('#btn-save-schedule-modifications').on('click', function() {
                if (stagedChanges.length === 0) {
                    return;
                }

                Swal.fire({
                    title: '¿Confirmar modificaciones?',
                    text: 'Se aplicarán los cambios registrados y el estado de la programación cambiará a Reprogramado.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, aplicar cambios',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: `{{ url('admin/schedules') }}/${activeOperationId}/modify`,
                            type: 'POST',
                            data: {
                                _token: '{{ csrf_token() }}',
                                changes: stagedChanges
                            },
                            success: function(res) {
                                $('#modify-schedule-modal').modal('hide');
                                Swal.fire({
                                    title: '¡Programación Reprogramada!',
                                    text: res.message,
                                    icon: 'success'
                                });
                                dataTable.ajax.reload();
                            },
                            error: function(xhr) {
                                const msg = xhr.responseJSON?.message || 'Error al guardar los cambios.';
                                Swal.fire('Error', msg, 'error');
                            }
                        });
                    }
                });
            });
        });
    </script>
@stop