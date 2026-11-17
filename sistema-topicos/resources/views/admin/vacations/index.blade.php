@extends('layouts.admin.crud')

@section('title', 'Vacaciones | Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)
@section('plugins.Select2', true)

@section('crud-content')
    <x-admin.crud-header
        title="Vacaciones"
        description="Solicitudes de vacaciones del personal nombrado y de contrato permanente"
        button-text="Nueva solicitud"
        button-target="#vacation-modal"
    />

    <div class="card crud-table-card">
        <div class="card-body">
            <div class="crud-filters-panel">
                <div class="crud-filters" aria-label="Filtros de vacaciones">
                    <label class="crud-filter-field crud-filter-global-field">
                        <span>Buscar</span>
                        <input type="search" id="vacation-filter-global" class="form-control"
                            placeholder="Buscar por personal, DNI o notas">
                    </label>
                    <label class="crud-filter-field">
                        <span>Estado</span>
                        <select id="vacation-filter-status" class="form-select">
                            <option value="">Todos los estados</option>
                            <option value="0">Pendiente</option>
                            <option value="1">Aprobada</option>
                            <option value="2">Rechazada</option>
                        </select>
                    </label>
                    <button type="button" id="vacation-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <table id="vacations-table" class="table crud-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Personal</th>
                            <th>F. Inicio</th>
                            <th>F. Fin</th>
                            <th>Días solicitados</th>
                            <th>Días disponibles</th>
                            <th>Creación</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    @include('admin.vacations.modal')
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            const statusStyles = { 0: 'bg-warning text-dark', 1: 'bg-success', 2: 'bg-danger' };
            const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content
                || document.querySelector('input[name="_token"]')?.value || '';

            // Botones de aprobar / rechazar (solo solicitudes pendientes). Usan el mismo
            // formulario con confirmación (data-confirm) que activar/eliminar en crud.js.
            const reviewAction = (row, route, { title, text, button, icon, css, label }) => `
                <form action="${AdminCrud.escapeAttr(route)}" method="POST" class="d-inline"
                    data-confirm data-confirm-title="${AdminCrud.escapeAttr(title)}"
                    data-confirm-text="${AdminCrud.escapeAttr(text)}"
                    data-confirm-button="${AdminCrud.escapeAttr(button)}">
                    <input type="hidden" name="_token" value="${AdminCrud.escapeAttr(csrf())}">
                    <input type="hidden" name="_method" value="PATCH">
                    <button type="submit" class="crud-action ${css}" title="${label}" aria-label="${label}">
                        <i class="bi ${icon}"></i>
                    </button>
                </form>`;

            AdminCrud.initListing({
                table: '#vacations-table',
                ajaxUrl: @json(route('admin.vacations.index')),
                order: [[5, 'desc']], // Ordenar por fecha de creación descendente
                globalFilter: '#vacation-filter-global',
                statusFilter: { input: '#vacation-filter-status', column: 6 }, // Columna 6 es Estado
                clearButton: '#vacation-filter-clear',
                language: {
                    emptyTable: 'No hay solicitudes de vacaciones registradas',
                    infoEmpty: 'Mostrando 0 a 0 de 0 solicitudes',
                    infoFiltered: '(filtrado de _MAX_ solicitudes)',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ solicitudes',
                    zeroRecords: 'No se encontraron solicitudes',
                },
                columns: [
                    {
                        data: 'personnel',
                        render: (v) => v ? window.jQuery.fn.dataTable.render.text().display(`${v.full_name} (${v.dni})`) : '—'
                    },
                    { data: 'start_date', render: (v) => v || '—' },
                    { data: 'end_date', render: (v) => v || '—' },
                    { data: 'days_requested' },
                    {
                        data: 'available_days',
                        render: (v, type, row) => type === 'display' ? `${v} de {{ \App\Models\Vacation::DAYS_PER_YEAR }} (${row.year})` : v
                    },
                    { data: 'created_at_sort', render: (v, type, row) => type === 'display' ? row.created_at_full : v },
                    {
                        data: 'status', orderable: false,
                        render: (v, type, row) => type === 'display'
                            ? `<span class="badge ${statusStyles[v] || 'bg-secondary'}">${row.status_label}</span>`
                            : v,
                    },
                    {
                        data: null, orderable: false, searchable: false,
                        render: (row) => {
                            const isPending = Number(row.status) === 0;
                            return AdminCrud.actionsCell(row, {
                                modal: '#vacation-modal',
                                canEdit: () => isPending,
                                canToggle: () => false,
                                canDelete: () => isPending,
                                extraActions: isPending
                                    ? reviewAction(row, `{{ url('admin/vacations') }}/${row.id}/approve`, {
                                        title: '¿Aprobar esta solicitud?',
                                        text: 'Los días solicitados se descontarán de los días disponibles del año.',
                                        button: 'Sí, aprobar', icon: 'bi-check-lg', css: 'crud-action-toggle-on', label: 'Aprobar',
                                    }) + reviewAction(row, `{{ url('admin/vacations') }}/${row.id}/reject`, {
                                        title: '¿Rechazar esta solicitud?',
                                        text: 'Los días solicitados no se descontarán de los días disponibles.',
                                        button: 'Sí, rechazar', icon: 'bi-x-lg', css: 'crud-action-delete', label: 'Rechazar',
                                    })
                                    : '',
                                editRoute: (id) => `{{ url('admin/vacations') }}/${id}`,
                                deleteRoute: (id) => `{{ url('admin/vacations') }}/${id}`,
                                deleteTitle: '¿Eliminar esta solicitud de vacaciones?',
                                deleteText: 'La solicitud desaparecerá del listado.',
                                entityLabel: (r) => `la solicitud de ${r.personnel ? r.personnel.full_name : ''}`,
                            });
                        },
                    },
                ],
            });

            // Cálculo visual de fecha de fin según fecha de inicio y días solicitados
            const calcVacationEndDate = () => {
                const daysInput = document.querySelector('#vacation-days-requested');
                const startInput = document.querySelector('#vacation-start-date');
                const endInput = document.querySelector('#vacation-end-date');
                if (!daysInput || !startInput || !endInput) return;

                const days = parseInt(daysInput.value, 10);
                const startDateVal = startInput.value;

                if (days && days > 0 && startDateVal) {
                    const parts = startDateVal.split('-').map(Number);
                    if (parts.length === 3) {
                        const date = new Date(parts[0], parts[1] - 1, parts[2]);
                        date.setDate(date.getDate() + (days - 1));

                        const y = date.getFullYear();
                        const m = String(date.getMonth() + 1).padStart(2, '0');
                        const d = String(date.getDate()).padStart(2, '0');
                        endInput.value = `${y}-${m}-${d}`;
                        return;
                    }
                }
                endInput.value = '';
            };

            const vacationModal = document.querySelector('#vacation-modal');
            if (vacationModal) {
                const daysInput = vacationModal.querySelector('#vacation-days-requested');
                const startInput = vacationModal.querySelector('#vacation-start-date');

                daysInput?.addEventListener('input', calcVacationEndDate);
                daysInput?.addEventListener('change', calcVacationEndDate);
                startInput?.addEventListener('input', calcVacationEndDate);
                startInput?.addEventListener('change', calcVacationEndDate);

                vacationModal.addEventListener('shown.bs.modal', calcVacationEndDate);
            }
        });
    </script>
@stop
