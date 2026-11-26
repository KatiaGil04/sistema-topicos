@extends('layouts.admin.crud')

@section('title', 'Nueva Programación | Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Sweetalert2', true)

@section('css')
    @parent
    <link rel="stylesheet" href="{{ asset('css/admin/crud-schedules.css') }}?v={{ filemtime(public_path('css/admin/crud-schedules.css')) }}">
    <style>
        .day-check { min-width: 7.2rem; }
        .day-check .form-check-input { cursor: pointer; }
        #btn-save-individual:disabled { cursor: not-allowed; }
        .validation-general-box.is-ok { background-color: #f0fdf4; border-color: #bbf7d0; border-left-color: #16a34a; color: #166534; }
        [data-bs-theme='dark'] .validation-general-box.is-ok { background-color: #11281e !important; border-color: #1a5336 !important; border-left-color: #22c55e !important; color: #a7f3d0 !important; }
    </style>
@stop

@section('crud-content')
    <div class="mb-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="{{ route('admin.schedules.index') }}">Programaciones</a></li>
                <li class="breadcrumb-item active" aria-current="page">Nueva Programación</li>
            </ol>
        </nav>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h1 class="h3 fw-bold schedule-page-title mb-1">
                    <i class="bi bi-calendar-plus me-2 text-success"></i>Nueva Programación
                </h1>
                <p class="text-muted small mb-0">
                    Registra la programación de un grupo de personal. Selecciona el rango de fechas y el grupo;
                    puedes cambiar el conductor, los ayudantes y los días antes de validar la disponibilidad.
                </p>
            </div>
            <div>
                <a href="{{ route('admin.schedules.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Volver al listado
                </a>
            </div>
        </div>
    </div>

    <form id="form-individual-schedule" action="{{ route('admin.schedules.store') }}" method="POST">
        @csrf

        <div class="card schedule-header-card border-0 mb-4 p-4 shadow-sm">
            <div class="row g-3 align-items-end">
                <div class="col-lg-3 col-sm-6">
                    <label for="start_date" class="form-label fw-bold schedule-text-muted small mb-1">
                        Fecha de inicio: <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text schedule-input-icon"><i class="bi bi-calendar-event"></i></span>
                        <input type="date" class="form-control" id="start_date" name="start_date"
                            value="{{ now()->format('Y-m-d') }}" min="{{ now()->format('Y-m-d') }}" required>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <label for="end_date" class="form-label fw-bold schedule-text-muted small mb-1">
                        Fecha de fin: <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text schedule-input-icon"><i class="bi bi-calendar-check"></i></span>
                        <input type="date" class="form-control" id="end_date" name="end_date"
                            value="{{ now()->addDays(6)->format('Y-m-d') }}" min="{{ now()->format('Y-m-d') }}" required>
                    </div>
                </div>
                <div class="col-lg-6">
                    <label for="group_id" class="form-label fw-bold schedule-text-muted small mb-1">
                        Grupo de personal: <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text schedule-input-icon"><i class="bi bi-people-fill"></i></span>
                        <select class="form-select" id="group_id" name="group_id" required>
                            <option value="">-- Seleccione un grupo --</option>
                            @foreach ($groups as $group)
                                <option value="{{ $group->id }}">
                                    {{ $group->name }} — {{ $group->zone?->name ?? 'Sin zona' }} ({{ $group->shift?->name ?? 'Sin turno' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div id="group-panel" class="row g-4 mb-4" style="display: none;">
            {{-- Datos del grupo y tripulación --}}
            <div class="col-lg-7">
                <div class="group-work-card h-100">
                    <div class="group-card-header">
                        <span class="fw-bold fs-6 schedule-text-strong">
                            <i class="bi bi-person-lines-fill me-1 text-primary"></i>Tripulación
                        </span>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 small" id="info-shift">—</span>
                    </div>
                    <div class="group-card-body">
                        <div class="d-flex flex-wrap gap-4 small mb-3">
                            <div><span class="schedule-text-muted fw-semibold">Zona:</span> <span class="fw-bold schedule-text-strong ms-1" id="info-zone">—</span></div>
                            <div><span class="schedule-text-muted fw-semibold">Vehículo:</span>
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle ms-1" id="info-vehicle">—</span></div>
                        </div>
                        <hr class="my-2 schedule-border">

                        <div class="mb-3">
                            <label for="driver_id" class="form-label small fw-bold schedule-text-muted mb-1">Conductor: <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm js-revalidate" id="driver_id" name="driver_id" required>
                                @foreach ($drivers as $driver)
                                    <option value="{{ $driver->id }}">{{ $driver->first_name }} {{ $driver->last_name }} (DNI {{ $driver->dni }})</option>
                                @endforeach
                            </select>
                            <div class="small mt-1" id="feedback-driver"></div>
                        </div>
                        <div class="mb-3">
                            <label for="assistant1_id" class="form-label small fw-bold schedule-text-muted mb-1">Ayudante 1: <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm js-revalidate" id="assistant1_id" name="assistant1_id" required>
                                @foreach ($assistants as $asst)
                                    <option value="{{ $asst->id }}">{{ $asst->first_name }} {{ $asst->last_name }} (DNI {{ $asst->dni }})</option>
                                @endforeach
                            </select>
                            <div class="small mt-1" id="feedback-assistant1"></div>
                        </div>
                        <div class="mb-1">
                            <label for="assistant2_id" class="form-label small fw-bold schedule-text-muted mb-1">Ayudante 2:</label>
                            <select class="form-select form-select-sm js-revalidate" id="assistant2_id" name="assistant2_id">
                                <option value="">(Sin segundo ayudante)</option>
                                @foreach ($assistants as $asst)
                                    <option value="{{ $asst->id }}">{{ $asst->first_name }} {{ $asst->last_name }} (DNI {{ $asst->dni }})</option>
                                @endforeach
                            </select>
                            <div class="small mt-1" id="feedback-assistant2"></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Días de trabajo y feriados --}}
            <div class="col-lg-5">
                <div class="group-work-card h-100">
                    <div class="group-card-header">
                        <span class="fw-bold fs-6 schedule-text-strong">
                            <i class="bi bi-calendar-week me-1 text-primary"></i>Días de trabajo
                        </span>
                    </div>
                    <div class="group-card-body">
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            @foreach ($weekDays as $val => $label)
                                <div class="form-check day-check">
                                    <input class="form-check-input js-day js-revalidate" type="checkbox" name="work_days[]" value="{{ $val }}" id="day-{{ $val }}">
                                    <label class="form-check-label small" for="day-{{ $val }}">{{ $label }}</label>
                                </div>
                            @endforeach
                        </div>
                        <div class="holidays-box">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                <span class="fw-bold schedule-text-strong small">
                                    <i class="bi bi-calendar-heart me-1 text-danger"></i>Feriados en el rango:
                                </span>
                                <div class="form-check form-switch m-0">
                                    <input class="form-check-input js-revalidate" type="checkbox" id="con_descanso_feriados" name="con_descanso_feriados" value="1" checked>
                                    <label class="form-check-label fw-bold schedule-text-muted small" for="con_descanso_feriados">Con descanso en feriados</label>
                                </div>
                            </div>
                            <div id="holidays-text" class="small schedule-text-muted">Presione "Validar Disponibilidad" para ver los feriados.</div>
                            <div id="holidays-badges" class="d-flex flex-wrap gap-2 mt-2"></div>
                        </div>
                        <div class="small schedule-text-muted mt-3" id="dates-summary"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Resultado de la validación --}}
        <div id="validation-general-box" class="validation-general-box mb-4" style="display: none;">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                <h6 class="fw-bold mb-0" id="validation-title"></h6>
                <div>
                    <span id="badge-val-errors" class="badge bg-danger px-3 py-1">Errores: 0</span>
                    <span id="badge-val-warnings" class="badge bg-warning text-dark px-3 py-1 ms-1">Advertencias: 0</span>
                </div>
            </div>
            <div id="section-errors" class="mb-2" style="display: none;">
                <span class="fw-bold text-danger small"><i class="bi bi-x-circle me-1"></i>Inconsistencias (corríjalas para poder guardar):</span>
                <ul id="list-errors" class="small text-danger mb-2 ps-3"></ul>
            </div>
            <div id="section-warnings" style="display: none;">
                <span class="fw-bold text-warning-emphasis small"><i class="bi bi-exclamation-circle me-1"></i>Advertencias:</span>
                <ul id="list-warnings" class="small text-warning-emphasis mb-0 ps-3"></ul>
            </div>
        </div>

        <div class="card schedule-bottom-bar border-0 p-3 shadow-sm d-flex flex-row flex-wrap justify-content-end align-items-center gap-2">
            <span class="small schedule-text-muted me-auto" id="save-hint">
                <i class="bi bi-info-circle me-1"></i>El botón Guardar se activa después de validar la disponibilidad sin inconsistencias.
            </span>
            <a href="{{ route('admin.schedules.index') }}" class="btn btn-danger px-4">
                <i class="bi bi-x-circle me-1"></i> Cancelar
            </a>
            <button type="button" id="btn-validate-individual" class="btn btn-success px-4 fw-bold shadow-sm" disabled>
                <i class="bi bi-check-circle me-1"></i> Validar Disponibilidad
            </button>
            <button type="submit" id="btn-save-individual" class="btn btn-primary px-4 fw-bold shadow-sm" disabled>
                <i class="bi bi-save me-1"></i> Guardar
            </button>
        </div>
    </form>
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            const groups = @json($groupsData);
            const $save = $('#btn-save-individual');
            const $validate = $('#btn-validate-individual');

            const escapeHtml = (text) => $('<div>').text(text ?? '').html();

            // Cualquier cambio invalida la validación anterior: hay que volver a validar.
            function resetValidation() {
                $save.prop('disabled', true);
                $('#validation-general-box').hide();
                $('#feedback-driver, #feedback-assistant1, #feedback-assistant2').empty();
                $('#dates-summary').empty();
            }

            $('#group_id').on('change', function() {
                const g = groups[this.value];
                resetValidation();
                if (!g) {
                    $('#group-panel').hide();
                    $validate.prop('disabled', true);
                    return;
                }
                $('#info-zone').text(g.zone);
                $('#info-shift').text(g.shift);
                $('#info-vehicle').text(g.vehicle);
                if (g.driver_id) $('#driver_id').val(g.driver_id);
                if (g.assistant1_id) $('#assistant1_id').val(g.assistant1_id);
                $('#assistant2_id').val(g.assistant2_id || '');
                $('.js-day').each(function() {
                    this.checked = g.work_days.includes(this.value);
                });
                $('#group-panel').fadeIn(150);
                $validate.prop('disabled', false);
            });

            $(document).on('change', '.js-revalidate, #start_date, #end_date', resetValidation);

            function renderFeedback(key, fb) {
                const box = $('#feedback-' + key);
                if (!fb) { box.empty(); return; }
                const cls = fb.status === 'error' ? 'text-danger fw-semibold' : (fb.status === 'warning' ? 'text-warning-emphasis fw-semibold' : 'text-success');
                const icon = fb.status === 'error' ? 'bi-x-circle' : (fb.status === 'warning' ? 'bi-exclamation-triangle' : 'bi-check-circle');
                box.html(`<span class="${cls}"><i class="bi ${icon} me-1"></i>${escapeHtml(fb.message)}</span>`);
            }

            $validate.on('click', function() {
                const form = $('#form-individual-schedule');
                $validate.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1" role="status"></span> Validando...');

                $.ajax({
                    url: @json(route('admin.schedules.validate-individual')),
                    type: 'POST',
                    data: form.serialize(),
                    headers: { 'Accept': 'application/json' },
                    success: function(res) {
                        ['driver', 'assistant1', 'assistant2'].forEach(k => renderFeedback(k, res.feedback[k]));

                        if (res.holidays_found.length) {
                            $('#holidays-text').html(`<strong>Feriados encontrados (${res.holidays_found.length}):</strong>`);
                            $('#holidays-badges').html(res.holidays_found.map(h =>
                                `<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1"><i class="bi bi-calendar-event me-1"></i>${escapeHtml(h.date)}: ${escapeHtml(h.name)}</span>`
                            ).join(''));
                        } else {
                            $('#holidays-text').text('No hay feriados en el rango seleccionado.');
                            $('#holidays-badges').empty();
                        }

                        $('#dates-summary').html(res.dates_count
                            ? `<i class="bi bi-calendar2-check me-1"></i><strong>${res.dates_count}</strong> días a programar: ${res.dates_preview.join(', ')}${res.dates_count > res.dates_preview.length ? '…' : ''}`
                            : '');

                        const s = res.summary;
                        $('#badge-val-errors').text(`Errores: ${s.errors_count}`);
                        $('#badge-val-warnings').text(`Advertencias: ${s.warnings_count}`);
                        $('#list-errors').html(s.error_list.map(e => `<li>${escapeHtml(e)}</li>`).join(''));
                        $('#list-warnings').html(s.warning_list.map(w => `<li>${escapeHtml(w)}</li>`).join(''));
                        $('#section-errors').toggle(s.errors_count > 0);
                        $('#section-warnings').toggle(s.warnings_count > 0);
                        $('#validation-title')
                            .attr('class', 'fw-bold mb-0 ' + (res.is_valid ? 'text-success' : 'text-danger'))
                            .html(res.is_valid
                                ? '<i class="bi bi-check-circle-fill me-2"></i>Sin inconsistencias: ya puede guardar la programación'
                                : '<i class="bi bi-exclamation-triangle-fill me-2"></i>Existen inconsistencias');
                        $('#validation-general-box').toggleClass('is-ok', res.is_valid).fadeIn(150);

                        $save.prop('disabled', !res.is_valid);
                        Swal.fire({
                            toast: true, position: 'top-end', timer: 2500, showConfirmButton: false,
                            icon: res.is_valid ? 'success' : 'warning',
                            title: res.is_valid ? 'Disponibilidad validada' : 'Hay inconsistencias por corregir',
                        });
                    },
                    error: function(xhr) {
                        const errors = xhr.responseJSON?.errors;
                        const msg = errors ? Object.values(errors).flat().join('\n') : 'No se pudo validar la disponibilidad.';
                        Swal.fire('Atención', msg, 'warning');
                    },
                    complete: function() {
                        $validate.prop('disabled', !$('#group_id').val()).html('<i class="bi bi-check-circle me-1"></i> Validar Disponibilidad');
                    }
                });
            });

            $('#form-individual-schedule').on('submit', function(e) {
                e.preventDefault();
                if ($save.prop('disabled')) return;
                const form = $(this);

                Swal.fire({
                    title: '¿Guardar programación?',
                    text: 'Se generará la programación diaria del grupo para los días validados.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, guardar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (!result.isConfirmed) return;
                    $save.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1" role="status"></span> Guardando...');

                    $.ajax({
                        url: form.attr('action'),
                        type: 'POST',
                        data: form.serialize(),
                        headers: { 'Accept': 'application/json' },
                        success: function(res) {
                            Swal.fire('¡Programación registrada!', res.message, 'success')
                                .then(() => window.location.href = res.redirect);
                        },
                        error: function(xhr) {
                            $save.html('<i class="bi bi-save me-1"></i> Guardar');
                            const list = xhr.responseJSON?.errors_list;
                            const msg = xhr.responseJSON?.message || 'No se pudo guardar la programación.';
                            Swal.fire({ title: 'No se guardó', html: escapeHtml(msg) + (list ? '<ul class="text-start small mt-2">' + list.map(e => `<li>${escapeHtml(e)}</li>`).join('') + '</ul>' : ''), icon: 'error' });
                        }
                    });
                });
            });
        });
    </script>
@stop
