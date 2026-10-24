@extends('layouts.admin.crud')

@section('title', 'Gestión de Contratos | Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)
@section('plugins.Select2', true)

@section('crud-content')
    <x-admin.crud-header
        title="Gestión de Contratos"
        description="Administración de los contratos del personal y su disponibilidad operativa"
        button-text="Registrar contrato"
        button-target="#contract-modal"
    />

    <div class="card crud-table-card">
        <div class="card-body">
            <div class="crud-filters-panel">
                <div class="crud-filters" aria-label="Filtros de contratos">
                    <label class="crud-filter-field crud-filter-global-field">
                        <span>Buscar</span>
                        <input type="search" id="contract-filter-global" class="form-control"
                            placeholder="Buscar por personal, DNI o tipo">
                    </label>
                    <label class="crud-filter-field">
                        <span>Estado</span>
                        <select id="contract-filter-status" class="form-select">
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo / Finalizado</option>
                        </select>
                    </label>
                    <button type="button" id="contract-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <table id="contracts-table" class="table crud-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Personal</th>
                            <th>Tipo de Contrato</th>
                            <th>F. Inicio</th>
                            <th>F. Fin</th>
                            <th>Salario</th>
                            <th>Período de Prueba</th>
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

    @include('admin.contracts.modal')
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            AdminCrud.initListing({
                table: '#contracts-table',
                ajaxUrl: @json(route('admin.contracts.index')),
                order: [[6, 'desc']], // Ordenar por fecha de creación descendente
                globalFilter: '#contract-filter-global',
                statusFilter: { input: '#contract-filter-status', column: 7 }, // Columna 7 es Estado
                clearButton: '#contract-filter-clear',
                language: {
                    emptyTable: 'No hay contratos registrados',
                    infoEmpty: 'Mostrando 0 a 0 de 0 contratos',
                    infoFiltered: '(filtrado de _MAX_ contratos)',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ contratos',
                    zeroRecords: 'No se encontraron contratos',
                },
                columns: [
                    { 
                        data: 'personnel', 
                        render: (v) => v ? window.jQuery.fn.dataTable.render.text().display(`${v.full_name} (${v.dni})`) : '—' 
                    },
                    { 
                        data: 'contract_type', 
                        render: (v) => v ? `<span class="badge bg-info text-dark">${window.jQuery.fn.dataTable.render.text().display(v.name)}</span>` : '—' 
                    },
                    { data: 'start_date', render: (v) => v || '—' },
                    { data: 'end_date', render: (v) => v || '<span class="text-muted">Indefinido</span>' },
                    { 
                        data: 'salary', 
                        render: (v) => v ? `S/. ${parseFloat(v).toFixed(2)}` : '—' 
                    },
                    { data: 'trial_period', render: (v) => v ? window.jQuery.fn.dataTable.render.text().display(v) : '—' },
                    { data: 'created_at_sort', render: (v, type, row) => type === 'display' ? row.created_at_full : v },
                    {
                        data: 'status', orderable: false,
                        render: (v, type, row) => type === 'display'
                            ? AdminCrud.statusBadge(row, { 1: 'Activo', 0: 'Inactivo' })
                            : v,
                    },
                    {
                        data: null, orderable: false, searchable: false,
                        render: (row) => AdminCrud.actionsCell(row, {
                            modal: '#contract-modal',
                            editRoute: (id) => `{{ url('admin/contracts') }}/${id}`,
                            toggleRoute: (id) => `{{ url('admin/contracts') }}/${id}/status`,
                            deleteRoute: (id) => `{{ url('admin/contracts') }}/${id}`,
                            deleteTitle: '¿Eliminar este contrato?',
                            entityLabel: (r) => `el contrato de ${r.personnel ? r.personnel.full_name : ''}`,
                            deactivateTitle: '¿Finalizar/Desactivar este contrato?',
                            activateTitle: '¿Activar este contrato?',
                            deactivateText: 'El personal dejará de estar disponible para programaciones.',
                            activateText: 'El personal volverá a estar disponible para programaciones.',
                        }),
                    },
                ],
            });
        });
    </script>
@stop