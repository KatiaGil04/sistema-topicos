@extends('layouts.admin.crud')

@section('title', 'Programación Masiva | Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Sweetalert2', true)

@section('css')
    @parent
    <link rel="stylesheet" href="{{ asset('css/admin/crud-schedules.css') }}?v={{ filemtime(public_path('css/admin/crud-schedules.css')) }}">
@stop

@section('crud-content')
    <div class="mb-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="{{ route('admin.schedules.index') }}">Programaciones</a></li>
                <li class="breadcrumb-item active" aria-current="page">Programación Masiva</li>
            </ol>
        </nav>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h1 class="h3 fw-bold schedule-page-title mb-1">
                    <i class="bi bi-calendar2-range me-2 text-primary"></i>Programación Masiva
                </h1>
                <p class="text-muted small mb-0">
                    Permite generar la programación de todos los grupos creados. Se debe seleccionar la fecha de inicio y la fecha de fin.
                </p>
            </div>
            <div>
                <a href="{{ route('admin.schedules.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Volver al listado
                </a>
            </div>
        </div>
    </div>

    <form id="form-massive-schedule" action="{{ route('admin.schedules.store-massive') }}" method="POST">
        @csrf

        {{-- Panel Superior: Rango de Fechas y Botón de Validación --}}
        <div class="card schedule-header-card border-0 mb-4 p-4 shadow-sm">
            <div class="row g-3 align-items-end mb-4">
                <div class="col-md-4 col-sm-6">
                    <label for="start_date" class="form-label fw-bold schedule-text-muted small mb-1">
                        Fecha de inicio: <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text schedule-input-icon"><i class="bi bi-calendar-event"></i></span>
                        <input type="date" class="form-control" id="start_date" name="start_date"
                            value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6">
                    <label for="end_date" class="form-label fw-bold schedule-text-muted small mb-1">
                        Fecha de fin: <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text schedule-input-icon"><i class="bi bi-calendar-check"></i></span>
                        <input type="date" class="form-control" id="end_date" name="end_date"
                            value="{{ now()->addDays(7)->format('Y-m-d') }}" required>
                    </div>
                </div>
                <div class="col-md-4 col-sm-12 text-md-start">
                    <button type="button" id="btn-validate-massive" class="btn btn-success w-100 fw-bold py-2 shadow-sm">
                        <i class="bi bi-check-circle me-1"></i> Validar Disponibilidad
                    </button>
                </div>
            </div>

            {{-- Filtro por Turno --}}
            <div class="d-flex align-items-center flex-wrap gap-2 mb-4 pb-3 border-bottom schedule-border">
                <span class="fw-bold schedule-text-muted small me-2"><i class="bi bi-funnel me-1"></i>Filtrar por Turno:</span>
                <button type="button" class="btn shift-filter-btn active" data-shift="all">
                    Todos los Turnos
                </button>
                @foreach ($shifts as $s)
                    <button type="button" class="btn shift-filter-btn" data-shift="{{ $s->name }}">
                        {{ $s->name }}
                    </button>
                @endforeach
            </div>

            {{-- Días Feriados en el Rango Seleccionado --}}
            <div class="holidays-box">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                    <span class="fw-bold schedule-text-strong small">
                        <i class="bi bi-calendar-heart me-1 text-danger"></i>Días Feriados en el Rango Seleccionado:
                    </span>
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input" type="checkbox" id="con_descanso_feriados" name="con_descanso_feriados" value="1" checked>
                        <label class="form-check-label fw-bold schedule-text-muted small" for="con_descanso_feriados">
                            Con descanso en feriados
                        </label>
                    </div>
                </div>
                <div id="holidays-found-container" class="small schedule-text-muted">
                    <span id="holidays-text">Seleccione un rango de fechas y presione "Validar Disponibilidad" para ver los feriados.</span>
                    <div id="holidays-badges" class="d-flex flex-wrap gap-2 mt-2" style="display: none;"></div>
                </div>
            </div>
        </div>

        {{-- Grupos de Trabajo --}}
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h5 class="fw-bold schedule-text-strong mb-0">
                <i class="bi bi-collection me-2 text-primary"></i>Grupos de Trabajo
            </h5>
            <span class="badge bg-secondary-subtle text-secondary-emphasis border">
                {{ $groups->count() }} grupos activos
            </span>
        </div>

        <div class="row g-3 mb-4" id="groups-container">
            @forelse ($groups as $group)
                @php
                    $workDaysFormatted = implode(', ', array_map('ucfirst', $group->work_days ?? []));
                @endphp
                <div class="col-lg-4 col-md-6 group-card-col" data-shift="{{ $group->shift?->name }}">
                    <div class="group-work-card" id="card-group-{{ $group->id }}">
                        <div class="group-card-header">
                            <span class="fw-bold fs-6 schedule-text-strong">
                                <i class="bi bi-people-fill me-1 text-primary"></i>{{ $group->name }}
                            </span>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 small">
                                {{ $group->shift?->name ?? 'Turno' }}
                            </span>
                        </div>
                        <div class="group-card-body">
                            <input type="hidden" name="groups[{{ $group->id }}][group_id]" value="{{ $group->id }}">

                            <div class="small mb-2">
                                <span class="schedule-text-muted fw-semibold">Zona:</span>
                                <span class="fw-bold schedule-text-strong ms-1">{{ $group->zone?->name ?? '—' }}</span>
                            </div>
                            <div class="small mb-2">
                                <span class="schedule-text-muted fw-semibold">Días:</span>
                                <span class="schedule-text-strong ms-1">{{ $workDaysFormatted }}</span>
                            </div>
                            <div class="small mb-3">
                                <span class="schedule-text-muted fw-semibold">Vehículo:</span>
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle ms-1">
                                    {{ $group->vehicle?->code ?? 'VEH-001' }} (Capacidad: {{ $group->vehicle?->capacity ?? 3 }})
                                </span>
                            </div>

                            <hr class="my-2 schedule-border">

                            {{-- Conductor --}}
                            <div class="mb-3">
                                <label class="form-label small fw-bold schedule-text-muted mb-1">
                                    Conductor: <span class="text-danger">*</span>
                                </label>
                                <select class="form-select form-select-sm select-group-driver"
                                    name="groups[{{ $group->id }}][driver_id]"
                                    data-group="{{ $group->id }}" required>
                                    @foreach ($drivers as $driver)
                                        <option value="{{ $driver->id }}" @selected($driver->id === $group->driver_id)>
                                             {{ $driver->first_name }} {{ $driver->last_name }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="driver-feedback small mt-1" id="driver-feedback-{{ $group->id }}">
                                    <span class="text-success"><i class="bi bi-check-circle me-1"></i>Conductor disponible</span>
                                </div>
                            </div>

                            {{-- Ayudante 1 --}}
                            <div class="mb-3">
                                <label class="form-label small fw-bold schedule-text-muted mb-1">
                                    Ayudante 1: <span class="text-danger">*</span>
                                </label>
                                <select class="form-select form-select-sm select-group-assistant1"
                                    name="groups[{{ $group->id }}][assistant1_id]"
                                    data-group="{{ $group->id }}" required>
                                    @foreach ($assistants as $asst)
                                        <option value="{{ $asst->id }}" @selected($asst->id === $group->assistant1_id)>
                                             {{ $asst->first_name }} {{ $asst->last_name }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="asst1-feedback small mt-1" id="asst1-feedback-{{ $group->id }}">
                                    <span class="text-success"><i class="bi bi-check-circle me-1"></i>Ayudante 1 disponible</span>
                                </div>
                            </div>

                            {{-- Ayudante 2 --}}
                            <div class="mb-2">
                                <label class="form-label small fw-bold schedule-text-muted mb-1">
                                    Ayudante 2:
                                </label>
                                <select class="form-select form-select-sm select-group-assistant2"
                                    name="groups[{{ $group->id }}][assistant2_id]"
                                    data-group="{{ $group->id }}">
                                    <option value="">(Sin segundo ayudante)</option>
                                    @foreach ($assistants as $asst)
                                        <option value="{{ $asst->id }}" @selected($asst->id === $group->assistant2_id)>
                                             {{ $asst->first_name }} {{ $asst->last_name }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="asst2-feedback small mt-1" id="asst2-feedback-{{ $group->id }}"></div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="alert alert-warning py-4 text-center schedule-modal-warning shadow-sm">
                        <i class="bi bi-exclamation-circle fs-3 d-block mb-2"></i>
                        No hay grupos de personal activos registrados. Cree primero un grupo en <a href="{{ route('admin.personnel-groups.index') }}" class="alert-link fw-bold">Grupos de Personal</a>.
                    </div>
                </div>
            @endforelse
        </div>

        {{-- Resultado de Validación General (Alerta) --}}
        <div id="validation-general-box" class="validation-general-box mb-4" style="display: none;">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                <div class="d-flex align-items-center">
                    <i class="bi bi-exclamation-triangle-fill text-danger fs-5 me-2"></i>
                    <h6 class="fw-bold text-danger mb-0">Resultado de Validación General</h6>
                </div>
                <div>
                    <span id="badge-val-errors" class="badge bg-danger px-3 py-1">Con Errores: 0</span>
                    <span id="badge-val-warnings" class="badge bg-warning text-dark px-3 py-1 ms-1">Con Advertencias: 0</span>
                </div>
            </div>
            <div class="small schedule-text-muted mb-2" id="val-groups-subtitle"></div>

            <div class="mt-3">
                {{-- Días no cubiertos --}}
                <div id="section-uncovered" class="mb-2" style="display: none;">
                    <span class="fw-bold schedule-text-strong small"><i class="bi bi-calendar-x me-1 text-danger"></i>Días no cubiertos:</span>
                    <ul id="list-uncovered" class="small schedule-text-muted mb-2 ps-3"></ul>
                </div>

                {{-- Errores --}}
                <div id="section-errors" class="mb-2" style="display: none;">
                    <span class="fw-bold text-danger small"><i class="bi bi-x-circle me-1"></i>Errores:</span>
                    <ul id="list-errors" class="small text-danger mb-2 ps-3"></ul>
                </div>

                {{-- Advertencias --}}
                <div id="section-warnings" class="mb-1" style="display: none;">
                    <span class="fw-bold text-warning-emphasis small"><i class="bi bi-exclamation-circle me-1"></i>Advertencias:</span>
                    <ul id="list-warnings" class="small text-warning-emphasis mb-0 ps-3"></ul>
                </div>
            </div>
        </div>

        {{-- Mensaje de validación exitosa (si no hay errores ni advertencias) --}}
        <div id="validation-success-box" class="alert alert-success d-flex align-items-center shadow-sm mb-4" style="display: none;">
            <i class="bi bi-check-circle-fill fs-3 me-3 text-success"></i>
            <div>
                <strong class="d-block">¡Disponibilidad validada con éxito!</strong>
                <span class="small">Todos los grupos de trabajo, conductores y ayudantes están disponibles en el período seleccionado.</span>
            </div>
        </div>

        {{-- Barra de Acciones Inferior --}}
        <div class="card schedule-bottom-bar border-0 p-3 shadow-sm d-flex flex-row justify-content-end align-items-center gap-2">
            <a href="{{ route('admin.schedules.index') }}" class="btn btn-danger px-4">
                <i class="bi bi-x-circle me-1"></i> Cancelar
            </a>
            <button type="submit" id="btn-save-massive" class="btn btn-primary px-4 fw-bold shadow-sm">
                <i class="bi bi-save me-1"></i> Guardar
            </button>
        </div>
    </form>
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            // Filtrar grupos por turno
            $('.shift-filter-btn').on('click', function() {
                $('.shift-filter-btn').removeClass('active');
                $(this).addClass('active');

                const selectedShift = $(this).data('shift');
                if (selectedShift === 'all') {
                    $('.group-card-col').fadeIn(200);
                } else {
                    $('.group-card-col').each(function() {
                        const cardShift = $(this).data('shift');
                        if (cardShift === selectedShift) {
                            $(this).fadeIn(200);
                        } else {
                            $(this).fadeOut(200);
                        }
                    });
                }
            });

            // Función de validación de disponibilidad
            function validateMassiveAvailability() {
                const startDate = $('#start_date').val();
                const endDate = $('#end_date').val();
                const conDescanso = $('#con_descanso_feriados').is(':checked') ? 1 : 0;

                if (!startDate || !endDate) {
                    Swal.fire('Atención', 'Debe seleccionar ambas fechas (inicio y fin).', 'warning');
                    return;
                }

                if (new Date(startDate) > new Date(endDate)) {
                    Swal.fire('Atención', 'La fecha de fin no puede ser anterior a la fecha de inicio.', 'warning');
                    return;
                }

                // Recopilar selección actual de grupos
                const groupsData = {};
                $('.group-work-card').each(function() {
                    const gId = $(this).find('input[name$="[group_id]"]').val();
                    const driverId = $(this).find('.select-group-driver').val();
                    const asst1Id = $(this).find('.select-group-assistant1').val();
                    const asst2Id = $(this).find('.select-group-assistant2').val();

                    if (gId) {
                        groupsData[gId] = {
                            group_id: gId,
                            driver_id: driverId,
                            assistant1_id: asst1Id,
                            assistant2_id: asst2Id
                        };
                    }
                });

                $('#btn-validate-massive').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1" role="status"></span> Validando...');

                $.ajax({
                    url: @json(route('admin.schedules.validate-massive')),
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        start_date: startDate,
                        end_date: endDate,
                        con_descanso_feriados: conDescanso,
                        groups: groupsData
                    },
                    success: function(res) {
                        $('#btn-validate-massive').prop('disabled', false).html('<i class="bi bi-check-circle me-1"></i> Validar Disponibilidad');

                        // 1. Mostrar Feriados
                        const badgesContainer = $('#holidays-badges');
                        if (res.holidays_found && res.holidays_found.length > 0) {
                            $('#holidays-text').html(`<strong>Feriados encontrados (${res.holidays_found.length}):</strong>`);
                            let hHtml = '';
                            res.holidays_found.forEach(h => {
                                hHtml += `<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1"><i class="bi bi-calendar-event me-1"></i>${h.date}: ${h.name}</span>`;
                            });
                            badgesContainer.html(hHtml).show();
                        } else {
                            $('#holidays-text').text('No se encontraron días feriados oficiales en el rango seleccionado.');
                            badgesContainer.hide().empty();
                        }

                        // 2. Actualizar Feedback en cada Tarjeta de Grupo
                        const uncoveredList = [];
                        let groupNamesList = [];

                        if (res.groups_validation) {
                            Object.values(res.groups_validation).forEach(gv => {
                                groupNamesList.push(`${gv.group_name} (${gv.zone_name})`);

                                const driverFb = $(`#driver-feedback-` + gv.group_id);
                                const asst1Fb = $(`#asst1-feedback-` + gv.group_id);
                                const asst2Fb = $(`#asst2-feedback-` + gv.group_id);

                                // Conductor
                                if (gv.driver_status === 'error') {
                                    driverFb.html(`<span class="text-danger fw-semibold"><i class="bi bi-x-circle me-1"></i>${gv.driver_feedback}</span>`);
                                } else if (gv.driver_status === 'warning') {
                                    driverFb.html(`<span class="text-warning-emphasis fw-semibold"><i class="bi bi-exclamation-triangle me-1"></i>${gv.driver_feedback}</span>`);
                                } else {
                                    driverFb.html(`<span class="text-success"><i class="bi bi-check-circle me-1"></i>${gv.driver_feedback}</span>`);
                                }

                                // Ayudante 1
                                if (gv.assistant1_status === 'error') {
                                    asst1Fb.html(`<span class="text-danger fw-semibold"><i class="bi bi-x-circle me-1"></i>${gv.assistant1_feedback}</span>`);
                                } else if (gv.assistant1_status === 'warning') {
                                    asst1Fb.html(`<span class="text-warning-emphasis fw-semibold"><i class="bi bi-exclamation-triangle me-1"></i>${gv.assistant1_feedback}</span>`);
                                } else {
                                    asst1Fb.html(`<span class="text-success"><i class="bi bi-check-circle me-1"></i>${gv.assistant1_feedback}</span>`);
                                }

                                // Ayudante 2
                                if (gv.assistant2_id) {
                                    if (gv.assistant2_status === 'error') {
                                        asst2Fb.html(`<span class="text-danger fw-semibold"><i class="bi bi-x-circle me-1"></i>${gv.assistant2_feedback}</span>`);
                                    } else if (gv.assistant2_status === 'warning') {
                                        asst2Fb.html(`<span class="text-warning-emphasis fw-semibold"><i class="bi bi-exclamation-triangle me-1"></i>${gv.assistant2_feedback}</span>`);
                                    } else {
                                        asst2Fb.html(`<span class="text-success"><i class="bi bi-check-circle me-1"></i>${gv.assistant2_feedback}</span>`);
                                    }
                                } else {
                                    asst2Fb.empty();
                                }

                                if (gv.uncovered_days > 0) {
                                    uncoveredList.push(`<strong>${gv.group_name}:</strong> ${gv.uncovered_days_text}`);
                                }
                            });
                        }

                        // 3. Resultado de Validación General
                        const errorsCount = res.summary.errors_count;
                        const warningsCount = res.summary.warnings_count;

                        $('#badge-val-errors').text(`Con Errores: ${errorsCount}`);
                        $('#badge-val-warnings').text(`Con Advertencias: ${warningsCount}`);
                        $('#val-groups-subtitle').text(`Grupos analizados: ${groupNamesList.join(', ')}`);

                        if (errorsCount > 0 || warningsCount > 0 || uncoveredList.length > 0) {
                            $('#validation-success-box').hide();
                            $('#validation-general-box').fadeIn();

                            // Días no cubiertos
                            if (uncoveredList.length > 0) {
                                let uncHtml = '';
                                uncoveredList.forEach(u => uncHtml += `<li>${u}</li>`);
                                $('#list-uncovered').html(uncHtml);
                                $('#section-uncovered').show();
                            } else {
                                $('#section-uncovered').hide();
                            }

                            // Errores
                            if (res.summary.error_list && res.summary.error_list.length > 0) {
                                let errHtml = '';
                                res.summary.error_list.forEach(e => errHtml += `<li>${e}</li>`);
                                $('#list-errors').html(errHtml);
                                $('#section-errors').show();
                            } else {
                                $('#section-errors').hide();
                            }

                            // Advertencias
                            if (res.summary.warning_list && res.summary.warning_list.length > 0) {
                                let warnHtml = '';
                                res.summary.warning_list.forEach(w => warnHtml += `<li>${w}</li>`);
                                $('#list-warnings').html(warnHtml);
                                $('#section-warnings').show();
                            } else {
                                $('#section-warnings').hide();
                            }
                        } else {
                            $('#validation-general-box').hide();
                            $('#validation-success-box').fadeIn();
                        }
                    },
                    error: function() {
                        $('#btn-validate-massive').prop('disabled', false).html('<i class="bi bi-check-circle me-1"></i> Validar Disponibilidad');
                        Swal.fire('Error', 'No se pudo validar la disponibilidad. Verifique los datos.', 'error');
                    }
                });
            }

            // Click en Validar Disponibilidad
            $('#btn-validate-massive').on('click', validateMassiveAvailability);

            // Validar al cambiar fechas o checkbox de feriados
            $('#start_date, #end_date, #con_descanso_feriados').on('change', () => {
                validateMassiveAvailability();
            });

            // Validar al cambiar cualquier conductor o ayudante
            $(document).on('change', '.select-group-driver, .select-group-assistant1, .select-group-assistant2', () => {
                validateMassiveAvailability();
            });

            // Disparar validación inicial al cargar la página
            validateMassiveAvailability();

            // Envío del formulario
            $('#form-massive-schedule').on('submit', function(e) {
                e.preventDefault();

                Swal.fire({
                    title: '¿Confirmar Programación Masiva?',
                    text: 'Se generará la programación diaria para todos los grupos en el rango de fechas indicado.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, generar programación',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $('#btn-save-massive').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1" role="status"></span> Guardando...');

                        $.ajax({
                            url: $(this).attr('action'),
                            type: 'POST',
                            data: $(this).serialize(),
                            success: function(res) {
                                Swal.fire({
                                    title: '¡Programación Exitosa!',
                                    text: res.message,
                                    icon: 'success'
                                }).then(() => {
                                    window.location.href = res.redirect || @json(route('admin.schedules.index'));
                                });
                            },
                            error: function(xhr) {
                                $('#btn-save-massive').prop('disabled', false).html('<i class="bi bi-save me-1"></i> Guardar');
                                const msg = xhr.responseJSON?.message || 'Error al procesar la programación masiva.';
                                Swal.fire('Error', msg, 'error');
                            }
                        });
                    }
                });
            });
        });
    </script>
@stop
