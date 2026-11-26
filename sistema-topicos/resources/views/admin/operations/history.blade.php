@extends('layouts.admin.crud')

@section('title', 'Historial de recorridos | Proyecto RSU')

@section('plugins.Jquery', true)
@section('plugins.Datatables', true)
@section('plugins.DatatablesButtons', true)
@section('plugins.Sweetalert2', true)

@section('css')
    @parent
    <link rel="stylesheet" href="{{ asset('css/admin/crud-schedules.css') }}?v={{ filemtime(public_path('css/admin/crud-schedules.css')) }}">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <style>
        .dt-buttons .btn { font-size: 0.8rem; padding: 0.25rem 0.65rem; border-radius: 0.35rem; }
        #route-map { height: 460px; border-radius: 0.5rem; }
    </style>
@stop

@section('crud-content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold schedule-page-title mb-1">
                <i class="bi bi-clock-history me-2 text-primary"></i>Historial de recorridos
            </h1>
            <p class="schedule-text-muted small mb-0">
                Recorridos iniciados y finalizados con su trayectoria GPS. Los que están en curso se actualizan en tiempo real.
            </p>
        </div>
        <div>
            <a href="{{ route('admin.operations.monitoring') }}" class="btn btn-outline-primary d-inline-flex align-items-center">
                <i class="bi bi-broadcast me-2"></i><span class="fw-bold">Monitoreo en tiempo real</span>
            </a>
        </div>
    </div>

    <div class="card crud-table-card shadow-sm border-0 mb-4">
        <div class="card-body">
            <div class="crud-filters-panel mb-3">
                <div class="crud-filters" aria-label="Filtros del historial">
                    <label class="crud-filter-field">
                        <span>Desde</span>
                        <input type="date" id="filter-start-date" class="form-control form-control-sm" value="{{ now()->subDays(30)->format('Y-m-d') }}">
                    </label>
                    <label class="crud-filter-field">
                        <span>Hasta</span>
                        <input type="date" id="filter-end-date" class="form-control form-control-sm" value="{{ now()->format('Y-m-d') }}">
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
                    <label class="crud-filter-field">
                        <span>Estado</span>
                        <select id="filter-status" class="form-select form-select-sm">
                            <option value="">En curso y finalizados</option>
                            <option value="{{ \App\Models\Operation::STATUS_IN_PROGRESS }}">En recorrido</option>
                            <option value="{{ \App\Models\Operation::STATUS_FINISHED }}">Finalizados</option>
                        </select>
                    </label>
                    <button type="button" id="btn-clear-filters" class="btn btn-outline-secondary btn-sm crud-filter-clear">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </div>

            <div class="crud-data-panel">
                <table id="history-table" class="table crud-table table-hover align-middle" style="width:100%">
                    <thead>
                        <tr>
                            <th>FECHA</th>
                            <th>CÓDIGO</th>
                            <th>ZONA</th>
                            <th>TURNO</th>
                            <th>VEHÍCULO</th>
                            <th>CONDUCTOR</th>
                            <th>INICIO</th>
                            <th>FIN</th>
                            <th>DURACIÓN</th>
                            <th>PUNTOS GPS</th>
                            <th>ESTADO</th>
                            <th class="text-end">ACCIONES</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="route-map-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content crud-modal">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-geo-alt me-2"></i>Recorrido <span id="route-map-title"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex flex-wrap gap-3 small mb-2">
                        <span><i class="bi bi-circle-fill text-success me-1"></i>Inicio</span>
                        <span><i class="bi bi-circle-fill me-1" style="color:#012549"></i>Posición final / actual</span>
                        <span><i class="bi bi-dash-lg text-danger me-1"></i>Trayectoria GPS</span>
                        <span><i class="bi bi-square-fill me-1" style="color:#3b82f6;opacity:.5"></i>Zona</span>
                        <span class="ms-auto text-muted" id="route-map-live"></span>
                    </div>
                    <div id="route-map"></div>
                </div>
                <div class="modal-footer">
                    <a href="#" id="route-map-detail" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-earmark-bar-graph me-1"></i>Ver detalle de operación</a>
                    <button type="button" class="btn btn-primary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        window._AdminLTE_Ready(() => {
            const historyUrl = @json(route('admin.operations.history'));
            const exportCols = [0, 1, 2, 3, 4, 5, 6, 7, 8, 9];

            const dataTable = $('#history-table').DataTable({
                processing: true,
                ajax: {
                    url: historyUrl,
                    data: d => {
                        d.start_date = $('#filter-start-date').val();
                        d.end_date = $('#filter-end-date').val();
                        d.zone = $('#filter-zone').val();
                        d.status = $('#filter-status').val();
                    }
                },
                dom: '<"d-flex flex-wrap justify-content-between align-items-center mb-3"Bf>rt<"d-flex flex-wrap justify-content-between align-items-center mt-3"ip>',
                buttons: [
                    { extend: 'excelHtml5', text: '<i class="bi bi-file-earmark-excel me-1 text-success"></i> Excel', className: 'btn btn-dt-export me-1', title: 'Historial de recorridos', exportOptions: { columns: exportCols } },
                    { extend: 'pdfHtml5', text: '<i class="bi bi-file-earmark-pdf me-1 text-danger"></i> PDF', className: 'btn btn-dt-export me-1', title: 'Historial de recorridos', orientation: 'landscape', exportOptions: { columns: exportCols } },
                    { extend: 'print', text: '<i class="bi bi-printer me-1 text-primary"></i> Imprimir', className: 'btn btn-dt-export me-1', title: 'Historial de recorridos', exportOptions: { columns: exportCols } },
                    { extend: 'colvis', text: '<i class="bi bi-columns-gap me-1 text-secondary"></i> Columnas', className: 'btn btn-dt-export' }
                ],
                order: [[0, 'desc']],
                columns: [
                    { data: 'date', render: (d, type, row) => (type === 'sort' || type === 'type') ? row.date_sort : `<span class="fw-bold schedule-text-strong">${d}</span>` },
                    { data: 'code', render: d => `<small class="fw-semibold">${d}</small>` },
                    { data: 'zone', render: d => `<span class="fw-semibold schedule-text-strong">${d}</span>` },
                    { data: 'shift', render: d => `<span class="badge bg-secondary-subtle text-secondary-emphasis border px-2">${d}</span>` },
                    { data: 'vehicle', render: d => `<small>${d}</small>` },
                    { data: 'driver', render: d => `<small class="fw-semibold text-primary">${d}</small>` },
                    { data: 'start' },
                    { data: 'end' },
                    { data: 'duration' },
                    { data: 'points', className: 'text-center' },
                    { data: 'status_badge' },
                    { data: 'actions', orderable: false, searchable: false, className: 'text-end' }
                ],
                language: {
                    search: 'Buscar:',
                    zeroRecords: 'No hay recorridos en el rango seleccionado',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ recorridos',
                    infoEmpty: 'Mostrando 0 a 0 de 0 recorridos',
                    infoFiltered: '(filtrado de _MAX_ registros totales)',
                    processing: 'Cargando...',
                    paginate: { first: 'Primero', last: 'Último', next: 'Siguiente', previous: 'Anterior' }
                }
            });

            $('#filter-start-date, #filter-end-date, #filter-zone, #filter-status').on('change', () => dataTable.ajax.reload());
            $('#btn-clear-filters').on('click', () => {
                $('#filter-start-date, #filter-end-date, #filter-zone, #filter-status').val('');
                dataTable.ajax.reload();
            });

            setInterval(() => {
                if (dataTable.rows().data().toArray().some(r => r.status === 'EN_RECORRIDO')) {
                    dataTable.ajax.reload(null, false);
                }
            }, 15000);

            let map = null;
            let layers = null;
            let liveTimer = null;
            let currentId = null;

            const startIcon = L.divIcon({
                html: '<div style="background:#28a745;color:#fff;width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.3)"><i class="bi bi-play-fill"></i></div>',
                iconSize: [28, 28], iconAnchor: [14, 14], className: ''
            });
            const truckIcon = L.divIcon({
                html: '<div style="background:#012549;color:#fff;width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:2px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.3)"><i class="bi bi-truck" style="font-size:14px"></i></div>',
                iconSize: [32, 32], iconAnchor: [16, 16], className: ''
            });

            function drawRoute(res, fit) {
                layers.clearLayers();
                const bounds = [];
                if (Array.isArray(res.polygon) && res.polygon.length >= 3) {
                    const zone = L.polygon(res.polygon, { color: '#012549', fillColor: '#3b82f6', fillOpacity: 0.18, weight: 2 }).addTo(layers);
                    bounds.push(zone);
                }
                if (res.points.length) {
                    if (res.points.length > 1) {
                        bounds.push(L.polyline(res.points, { color: '#dc3545', weight: 4, opacity: 0.9, dashArray: '6, 6' }).addTo(layers));
                    }
                    L.marker(res.points[0], { icon: startIcon }).addTo(layers).bindPopup('<strong>Inicio del recorrido</strong>');
                    L.marker(res.points[res.points.length - 1], { icon: truckIcon }).addTo(layers)
                        .bindPopup(res.status === 'EN_RECORRIDO' ? '<strong>Posición actual</strong>' : '<strong>Fin del recorrido</strong>');
                }
                if (fit && bounds.length) {
                    map.fitBounds(L.featureGroup(bounds).getBounds(), { padding: [30, 30] });
                }
                $('#route-map-live').text(res.status === 'EN_RECORRIDO'
                    ? `En curso · ${res.points.length} puntos · se actualiza cada 10 s`
                    : `${res.points.length} puntos GPS`);
            }

            function loadRoute(fit) {
                return $.getJSON(historyUrl, { operation: currentId }).then(res => {
                    $('#route-map-title').text(`${res.code} — ${res.zone}`);
                    $('#route-map-detail').attr('href', res.detail_url);
                    drawRoute(res, fit);
                    return res;
                });
            }

            $(document).on('click', '.btn-route-map', function() {
                currentId = $(this).data('id');
                $('#route-map-modal').modal('show');
            });

            $('#route-map-modal').on('shown.bs.modal', () => {
                if (!map) {
                    map = L.map('route-map').setView([-6.7714, -79.8409], 14);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
                    layers = L.layerGroup().addTo(map);
                }
                map.invalidateSize();
                loadRoute(true).then(res => {
                    clearInterval(liveTimer);
                    if (res.status === 'EN_RECORRIDO') {
                        liveTimer = setInterval(() => loadRoute(false), 10000);
                    }
                }).fail(() => Swal.fire('Error', 'No se pudo cargar el recorrido.', 'error'));
            });

            $('#route-map-modal').on('hidden.bs.modal', () => clearInterval(liveTimer));
        });
    </script>
@stop
