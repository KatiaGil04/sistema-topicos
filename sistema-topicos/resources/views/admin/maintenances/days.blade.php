@extends('layouts.admin.crud')

@section('title', $maintenance->name.' - Días programados | Proyecto RSU')
@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('crud-content')
    @include('admin.maintenances.partials.breadcrumb', ['items' => [
        'Mantenimiento' => route('admin.maintenances.index'),
        $maintenance->name => route('admin.maintenances.schedules.index', $maintenance),
        $schedule->dayName() => null,
        $schedule->vehicle->name => null,
    ]])

    <x-admin.crud-header :title="$maintenance->name.' - Días programados'"
        :description="$schedule->typeName().' · '.$schedule->dayName().' de '.substr($schedule->start_time, 0, 5).' a '.substr($schedule->end_time, 0, 5).' · Responsable: '.$schedule->responsible->first_name.' '.$schedule->responsible->last_name"
        :show-button="false" />

    <div class="card crud-table-card">
        <div class="card-body">
            <div class="crud-data-panel">
                <table id="days-table" class="table crud-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Observación</th>
                            <th>Imagen</th>
                            <th>Estado</th>
                            <th>Editar</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    <x-admin.crud-modal
        id="day-modal"
        crud
        icon="bi bi-clipboard-check"
        title="Actualizar día de mantenimiento"
        edit-title="Actualizar día de mantenimiento"
        submit-text="Guardar cambios"
        :form-action="url()->current()"
    >
        <div class="mb-3">
            <label for="day-date" class="form-label">Fecha</label>
            <input type="text" id="day-date" class="form-control" readonly>
        </div>

        <div class="mb-3">
            <label for="day-observation" class="form-label">Observación</label>
            <textarea id="day-observation" name="observation" rows="3" maxlength="500" class="form-control"></textarea>
        </div>

        <div class="mb-3">
            <label for="day-image" class="form-label">Imagen</label>
            <input type="file" id="day-image" name="image" accept="image/*" class="form-control">
            <img id="day-image-preview" src="" alt="Imagen actual" class="maintenance-thumb mt-2" hidden>
        </div>

        <div class="form-check">
            <input type="checkbox" id="day-executed" name="executed" value="1" class="form-check-input">
            <label for="day-executed" class="form-check-label">Mantenimiento realizado</label>
        </div>
    </x-admin.crud-modal>
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            const baseUrl = @json(route('admin.maintenances.schedules.days.index', [$maintenance, $schedule]));
            const esc = AdminCrud.escapeAttr;

            const statuses = {
                done: '<span class="badge text-bg-success">Realizado</span>',
                not_done: '<span class="badge text-bg-danger">No realizado</span>',
                pending: '<span class="badge text-bg-warning">Pendiente</span>',
            };

            const image = (url) => url
                ? `<img src="${esc(url)}" alt="Imagen" class="maintenance-thumb crud-logo-thumb">`
                : '-';

            const editButton = (row) => `
                <button type="button" class="crud-action crud-action-edit" title="Editar"
                    data-bs-toggle="modal" data-bs-target="#day-modal" data-crud-mode="edit"
                    data-record="${esc(JSON.stringify(row))}" data-action="${baseUrl}/${row.id}">
                    <i class="bi bi-pencil"></i>
                </button>`;

            AdminCrud.initListing({
                table: '#days-table',
                ajaxUrl: baseUrl,
                order: [[0, 'asc']],
                pageLength: 10,
                language: { emptyTable: 'Este horario no tiene días generados' },
                columns: [
                    { data: 'date', render: (value, type, row) => type === 'display' ? row.date_display : value },
                    { data: 'observation', render: (value) => value ? esc(value) : '-' },
                    { data: 'image_url', orderable: false, render: (value) => image(value) },
                    { data: 'status', render: (value) => statuses[value] },
                    { data: null, orderable: false, render: (row) => editButton(row) },
                ],
            });

            const modal = document.querySelector('#day-modal');

            modal.addEventListener('show.bs.modal', (event) => {
                const record = JSON.parse(event.relatedTarget?.dataset.record || '{}');
                const preview = modal.querySelector('#day-image-preview');

                modal.querySelector('#day-date').value = record.date_display || '';
                modal.querySelector('#day-executed').checked = record.status === 'done';
                preview.src = record.image_url || '';
                preview.hidden = !record.image_url;
            });
        });
    </script>
@stop
