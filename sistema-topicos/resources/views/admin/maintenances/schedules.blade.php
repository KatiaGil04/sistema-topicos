@extends('layouts.admin.crud')

@section('title', $maintenance->name.' - Horarios | Proyecto RSU')
@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('crud-content')
    @include('admin.maintenances.partials.breadcrumb', ['items' => [
        'Mantenimiento' => route('admin.maintenances.index'),
        $maintenance->name => null,
    ]])

    <x-admin.crud-header :title="$maintenance->name.' / Horarios'"
        :description="'Del '.$maintenance->start_date->format('d/m/Y').' al '.$maintenance->end_date->format('d/m/Y')"
        button-text="Agregar horario" button-target="#schedule-modal" />

    <div class="card crud-table-card">
        <div class="card-body">
            <div class="crud-data-panel">
                <table id="schedules-table" class="table crud-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Día</th>
                            <th>Vehículo</th>
                            <th>Responsable</th>
                            <th>Tipo</th>
                            <th>Hora de inicio</th>
                            <th>Hora de fin</th>
                            <th>Días</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    <x-admin.crud-modal
        id="schedule-modal"
        crud
        icon="bi bi-calendar-plus"
        title="Registrar horario"
        edit-title="Editar horario"
        submit-text="Guardar horario"
        edit-submit-text="Guardar cambios"
        :form-action="route('admin.maintenances.schedules.store', $maintenance)"
    >
        <div class="mb-3">
            <label for="schedule-vehicle" class="form-label">Vehículo <span class="text-danger">*</span></label>
            <select id="schedule-vehicle" name="vehicle_id" required class="form-select">
                <option value="">Selecciona un vehículo</option>
                @foreach ($vehicles as $vehicle)
                    <option value="{{ $vehicle->id }}">{{ $vehicle->name }} ({{ $vehicle->plate }})</option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label for="schedule-type" class="form-label">Tipo de mantenimiento <span class="text-danger">*</span></label>
            <select id="schedule-type" name="type" required class="form-select">
                <option value="">Selecciona el tipo</option>
                @foreach ($types as $value => $name)
                    <option value="{{ $value }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label for="schedule-day" class="form-label">Día de la semana <span class="text-danger">*</span></label>
            <select id="schedule-day" name="day_of_week" required class="form-select">
                <option value="">Selecciona el día</option>
                @foreach ($days as $value => $name)
                    <option value="{{ $value }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-12 col-md-6">
                <label for="schedule-start" class="form-label">Hora de inicio <span class="text-danger">*</span></label>
                <input type="time" id="schedule-start" name="start_time" required class="form-control">
            </div>
            <div class="col-12 col-md-6">
                <label for="schedule-end" class="form-label">Hora de fin <span class="text-danger">*</span></label>
                <input type="time" id="schedule-end" name="end_time" required class="form-control">
            </div>
        </div>

        <div class="mb-1">
            <label for="schedule-responsible" class="form-label">Responsable <span class="text-danger">*</span></label>
            <select id="schedule-responsible" name="personnel_id" required class="form-select">
                <option value="">Selecciona el responsable</option>
                @foreach ($personnel as $person)
                    <option value="{{ $person->id }}">{{ $person->first_name }} {{ $person->last_name }}</option>
                @endforeach
            </select>
        </div>
    </x-admin.crud-modal>
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            const baseUrl = @json(route('admin.maintenances.schedules.index', $maintenance));
            const csrf = @json(csrf_token());
            const esc = AdminCrud.escapeAttr;

            const actions = (row) => `
                <div class="crud-actions">
                    <a href="${baseUrl}/${row.id}/days" class="crud-action crud-action-view" title="Ver días">
                        <i class="bi bi-eye"></i>
                    </a>
                    <button type="button" class="crud-action crud-action-edit" title="Editar"
                        data-bs-toggle="modal" data-bs-target="#schedule-modal" data-crud-mode="edit"
                        data-record="${esc(JSON.stringify(row))}" data-action="${baseUrl}/${row.id}">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <form action="${baseUrl}/${row.id}" method="POST" class="d-inline"
                        data-confirm data-confirm-title="¿Eliminar este horario?"
                        data-confirm-text="También se eliminarán los ${row.days_count} días generados con sus observaciones e imágenes."
                        data-confirm-button="Sí, eliminar">
                        <input type="hidden" name="_token" value="${csrf}">
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="crud-action crud-action-delete" title="Eliminar">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>
                </div>`;

            AdminCrud.initListing({
                table: '#schedules-table',
                ajaxUrl: baseUrl,
                order: [[0, 'asc']],
                pageLength: 10,
                language: { emptyTable: 'No hay horarios registrados' },
                columns: [
                    { data: 'day_name', render: (value, type, row) => type === 'sort' ? row.day_of_week : value },
                    { data: 'vehicle_name', render: (value) => esc(value) },
                    { data: 'responsible_name', render: (value) => esc(value) },
                    { data: 'type_name' },
                    { data: 'start_time_display' },
                    { data: 'end_time_display' },
                    { data: 'days_count' },
                    { data: null, orderable: false, render: (row) => actions(row) },
                ],
            });

            const modal = document.querySelector('#schedule-modal');
            const form = modal.querySelector('form');
            let originalDay = null;
            let confirmed = false;

            modal.addEventListener('show.bs.modal', (event) => {
                const record = JSON.parse(event.relatedTarget?.dataset.record || '{}');
                originalDay = record.day_of_week ? String(record.day_of_week) : null;
            });

            form.addEventListener('submit', (event) => {
                const newDay = form.elements.day_of_week.value;

                if (confirmed || !originalDay || newDay === originalDay) {
                    confirmed = false;
                    return;
                }

                event.preventDefault();
                event.stopPropagation();

                Swal.fire({
                    title: '¿Cambiar el día del horario?',
                    text: 'Se eliminarán los días generados con sus observaciones e imágenes y se generarán los días nuevos.',
                    icon: 'warning',
                    showCancelButton: true,
                    reverseButtons: true,
                    confirmButtonText: 'Sí, cambiar',
                    cancelButtonText: 'Cancelar',
                }).then((result) => {
                    if (result.isConfirmed) {
                        confirmed = true;
                        form.requestSubmit();
                    }
                });
            });
        });
    </script>
@stop
