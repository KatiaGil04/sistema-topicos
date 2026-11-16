@extends('layouts.admin.crud')

@section('title', 'Grupos de Personal | Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)
@section('plugins.Sweetalert2', true)

@section('crud-content')
    <x-admin.crud-header
        title="Lista de Grupos de Personal"
        description="Plantillas con turno, zona, vehículo y tripulación para agilizar la programación de rutas"
        button-text="Nuevo Grupo"
        button-target="#personnel-group-modal"
    />

    <div class="card crud-table-card shadow-sm border-0 mb-4">
        <div class="card-body">
            <div class="crud-filters-panel mb-3">
                <div class="crud-filters" aria-label="Filtros de grupos de personal">
                    <label class="crud-filter-field crud-filter-global-field">
                        <span>Buscar</span>
                        <input type="search" id="group-filter-global" class="form-control"
                            placeholder="Buscar por grupo, conductor, zona o vehículo">
                    </label>
                    <label class="crud-filter-field">
                        <span>Turno</span>
                        <select id="group-filter-shift" class="form-select">
                            <option value="">Todos los turnos</option>
                            @foreach ($shifts as $s)
                                <option value="{{ $s->name }}">{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="crud-filter-field">
                        <span>Estado</span>
                        <select id="group-filter-status" class="form-select">
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </label>
                    <button type="button" id="group-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <table id="personnel-groups-table" class="table crud-table table-hover align-middle" style="width:100%">
                    <thead>
                        <tr>
                            <th>NOMBRE</th>
                            <th>TURNO</th>
                            <th>ZONA</th>
                            <th>VEHÍCULO</th>
                            <th>CONDUCTOR</th>
                            <th>AYUDANTES</th>
                            <th>DÍAS</th>
                            <th>ESTADO</th>
                            <th>FECHA CREACIÓN</th>
                            <th class="text-end">ACCIONES</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    @include('admin.personnel-groups.modal')
@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            const dayAbbr = {
                'lunes': 'LUN',
                'martes': 'MAR',
                'miercoles': 'MIE',
                'miércoles': 'MIE',
                'jueves': 'JUE',
                'viernes': 'VIE',
                'sabado': 'SÁB',
                'sábado': 'SÁB',
                'domingo': 'DOM'
            };

            const dataTable = $('#personnel-groups-table').DataTable({
                processing: true,
                serverSide: false,
                ajax: {
                    url: @json(route('admin.personnel-groups.index')),
                },
                order: [[8, 'desc']],
                columns: [
                    {
                        data: 'name',
                        name: 'name',
                        render: function(data) {
                            return `<span class="fw-bold" style="color: var(--crud-text-strong);">${data}</span>`;
                        }
                    },
                    {
                        data: 'shift_name',
                        name: 'shift_name',
                        render: function(data) {
                            return `<span class="badge bg-secondary-subtle text-secondary-emphasis border">${data || '-'}</span>`;
                        }
                    },
                    {
                        data: 'zone_name',
                        name: 'zone_name',
                        render: function(data) {
                            return `<span>${data || '-'}</span>`;
                        }
                    },
                    {
                        data: 'vehicle_plate',
                        name: 'vehicle_plate',
                        render: function(data, type, row) {
                            if (!data) return '-';
                            return `<span class="text-nowrap"><i class="bi bi-truck me-1 text-muted"></i>${data} <small class="text-muted">(${row.vehicle_code})</small></span>`;
                        }
                    },
                    {
                        data: 'driver_name',
                        name: 'driver_name',
                        render: function(data, type, row) {
                            if (!data) return '-';
                            return `<div><i class="bi bi-person-badge me-1 text-primary"></i>${data}</div><small class="text-muted">DNI: ${row.driver_dni || '-'}</small>`;
                        }
                    },
                    {
                        data: 'assistants_text',
                        name: 'assistants_text',
                        render: function(data) {
                            return data ? `<span class="small">${data}</span>` : '<span class="text-muted small">Sin ayudantes</span>';
                        }
                    },
                    {
                        data: 'work_days',
                        name: 'work_days',
                        render: function(days) {
                            if (!days || !days.length) return '<span class="text-muted small">Ninguno</span>';
                            return days.map(d => {
                                const key = String(d).toLowerCase().trim();
                                const label = dayAbbr[key] || key.substring(0, 3).toUpperCase();
                                return `<span class="badge rounded-pill bg-info text-white me-1">${label}</span>`;
                            }).join('');
                        }
                    },
                    {
                        data: 'status',
                        name: 'status',
                        render: function(data) {
                            return data === 1
                                ? '<span class="badge bg-success">ACTIVO</span>'
                                : '<span class="badge bg-secondary">INACTIVO</span>';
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
                            const recordData = JSON.stringify({
                                name: row.name,
                                shift_id: row.shift_id,
                                zone_id: row.zone_id,
                                vehicle_id: row.vehicle_id,
                                driver_id: row.driver_id,
                                assistant1_id: row.assistant1_id,
                                assistant2_id: row.assistant2_id,
                                work_days: row.work_days,
                                status: row.status
                            }).replace(/"/g, '&quot;');

                            return `
                                <button type="button" class="btn btn-sm btn-warning me-1 group-btn-edit"
                                    data-bs-toggle="modal" data-bs-target="#personnel-group-modal"
                                    data-crud-mode="edit"
                                    data-action="{{ url('admin/personnel-groups') }}/${row.id}"
                                    data-record="${recordData}">
                                    <i class="bi bi-pencil-fill"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-danger group-btn-delete"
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

            // Filtros
            $('#group-filter-global').on('keyup', function() {
                dataTable.search(this.value).draw();
            });

            $('#group-filter-shift').on('change', function() {
                dataTable.column(1).search(this.value).draw();
            });

            $('#group-filter-status').on('change', function() {
                const val = this.value;
                if (val === '1') {
                    dataTable.column(7).search('ACTIVO').draw();
                } else if (val === '0') {
                    dataTable.column(7).search('INACTIVO').draw();
                } else {
                    dataTable.column(7).search('').draw();
                }
            });

            $('#group-filter-clear').on('click', function() {
                $('#group-filter-global').val('');
                $('#group-filter-shift').val('');
                $('#group-filter-status').val('');
                dataTable.search('').columns().search('').draw();
            });

            // Eliminar grupo
            $(document).on('click', '.group-btn-delete', function() {
                const id = $(this).data('id');
                const name = $(this).data('name');

                Swal.fire({
                    title: '¿Eliminar grupo de personal?',
                    text: `Se eliminará el grupo "${name}".`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: `{{ url('admin/personnel-groups') }}/${id}`,
                            type: 'DELETE',
                            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                            success: function(res) {
                                Swal.fire('Eliminado', res.message, 'success');
                                dataTable.ajax.reload();
                            },
                            error: function() {
                                Swal.fire('Error', 'No se pudo eliminar el grupo.', 'error');
                            }
                        });
                    }
                });
            });

            // Recargar tabla al guardar
            $('#personnel-group-modal').on('crud:saved', function() {
                dataTable.ajax.reload();
            });
        });
    </script>
@stop
