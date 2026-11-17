@extends('layouts.admin.crud')

@section('title', 'Zonas | Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)

@section('crud-content')
    <x-admin.crud-header title="Gestión de zonas"
        description="Administra las zonas operativas de recolección y sus límites en el mapa"
        button-text="Registrar zona" :button-route="route('admin.zones.create')">
        <x-slot:actions>
            <a href="{{ route('admin.zones.map') }}" class="crud-header__button">
                <i class="bi bi-map" aria-hidden="true"></i>
                <span>Ver mapa de zonas</span>
            </a>
        </x-slot:actions>
    </x-admin.crud-header>

    <div class="card crud-table-card">
        <div class="card-body">
            <div class="crud-filters-panel">
                <div class="crud-filters" aria-label="Filtros de zonas">
                    <label class="crud-filter-field crud-filter-global-field">
                        <span>Buscar</span>
                        <input type="search" id="zone-filter-global" class="form-control"
                            placeholder="Buscar por nombre de zona">
                    </label>
                    <label class="crud-filter-field">
                        <span>Distrito</span>
                        <select id="zone-filter-district" class="form-select">
                            <option value="">Todos los distritos</option>
                            @foreach ($districts as $district)
                                <option value="{{ $district->name }}" data-id="{{ $district->id }}">{{ $district->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="crud-filter-field">
                        <span>Sector</span>
                        <select id="zone-filter-sector" class="form-select">
                            <option value="">Todos los sectores</option>
                        </select>
                    </label>
                    <label class="crud-filter-field">
                        <span>Estado</span>
                        <select id="zone-filter-status" class="form-select">
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </label>
                    <button type="button" id="zone-filter-clear" class="btn btn-outline-secondary crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <table id="zones-table" class="table crud-table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Área</th>
                            <th>Distrito</th>
                            <th>Sector</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

@stop

@section('js')
    <script>
        window._AdminLTE_Ready(() => {
            const sectors = @json($sectors);
            const districtFilter = document.getElementById('zone-filter-district');
            const sectorFilter = document.getElementById('zone-filter-sector');

            // El filtro de sector solo ofrece los sectores del distrito elegido (o todos si no hay distrito).
            function fillSectorFilter() {
                const districtId = districtFilter.selectedOptions[0]?.dataset.id;
                const names = [...new Set(sectors
                    .filter((s) => !districtId || String(s.district_id) === districtId)
                    .map((s) => s.name))];

                sectorFilter.innerHTML = '';
                sectorFilter.append(new Option('Todos los sectores', ''));
                names.forEach((name) => sectorFilter.append(new Option(name, name)));
            }

            fillSectorFilter();

            AdminCrud.initListing({
                table: '#zones-table',
                ajaxUrl: @json(route('admin.zones.index')),
                order: [], // conserva el orden del servidor: las más recientes primero
                globalFilter: '#zone-filter-global',
                statusFilter: { input: '#zone-filter-status', column: 4 },
                extraFilters: [
                    { input: '#zone-filter-district', column: 2 },
                    { input: '#zone-filter-sector', column: 3 },
                ],
                clearButton: '#zone-filter-clear',
                language: {
                    emptyTable: 'No hay zonas registradas',
                    infoEmpty: 'Mostrando 0 a 0 de 0 zonas',
                    infoFiltered: '(filtrado de _MAX_ zonas)',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ zonas',
                    zeroRecords: 'No se encontraron zonas',
                },
                columns: [
                    { data: 'name', render: window.jQuery.fn.dataTable.render.text() },
                    {
                        data: 'area_m2', searchable: false,
                        render: (v, type) => type === 'display'
                            ? `${Number(v).toLocaleString('es-PE', { maximumFractionDigits: 2 })} m²`
                            : v,
                    },
                    { data: 'district_name', render: window.jQuery.fn.dataTable.render.text() },
                    { data: 'sector_name', render: window.jQuery.fn.dataTable.render.text() },
                    {
                        data: 'status', orderable: false,
                        render: (v, type, row) => type === 'display'
                            ? AdminCrud.statusBadge(row, { 1: 'Activo', 0: 'Inactivo' })
                            : v,
                    },
                    {
                        data: null, orderable: false, searchable: false,
                        render: (row) => AdminCrud.actionsCell(row, {
                            viewUrl: (id) => `{{ url('admin/zones') }}/${id}`,
                            editUrl: (id) => `{{ url('admin/zones') }}/${id}/edit`,
                            toggleRoute: (id) => `{{ url('admin/zones') }}/${id}/status`,
                            deleteRoute: (id) => `{{ url('admin/zones') }}/${id}`,
                            deleteTitle: '¿Eliminar esta zona?',
                            entityLabel: (r) => r.name,
                            deactivateTitle: '¿Desactivar esta zona?',
                            activateTitle: '¿Activar esta zona?',
                            deactivateText: 'No aparecerá disponible para programar, pero se conserva en el historial.',
                            activateText: 'Volverá a estar disponible para programar.',
                        }),
                    },
                ],
            });

            // Al cambiar de distrito se reinicia el filtro de sector (crud.js ya filtró la columna de distrito).
            districtFilter.addEventListener('change', () => {
                fillSectorFilter();
                window.jQuery(sectorFilter).trigger('change');
            });
            document.getElementById('zone-filter-clear').addEventListener('click', fillSectorFilter);
        });
    </script>
@stop
