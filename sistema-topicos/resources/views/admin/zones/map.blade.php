@extends('layouts.admin.crud')

@section('title', 'Mapa de zonas | Proyecto RSU')

@section('css')
    @parent
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
@stop

@section('crud-content')
    <div id="zones-map-page" class="crud-zones-map-page">
            <header class="crud-zones-map-header">
                <div>
                    <h1 id="zones-map-title">Mapa de zonas</h1>
                    <p>Consulta todas las zonas registradas sobre el mapa</p>
                    <span id="zones-map-summary" class="text-muted small" aria-live="polite">Cargando zonas…</span>
                </div>
                <a href="{{ route('admin.zones.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver al listado
                </a>
            </header>

            <div class="crud-zones-map-body">
                <aside class="crud-zones-map-sidebar" aria-label="Filtros y estadísticas del mapa">
                    <h3 class="crud-zone-section"><i class="bi bi-funnel" aria-hidden="true"></i> Filtros de búsqueda</h3>
                    <label for="zones-map-department" class="form-label">Departamento</label>
                    <select id="zones-map-department" class="form-select mb-3"><option value="">Todos los departamentos</option></select>
                    <label for="zones-map-province" class="form-label">Provincia</label>
                    <select id="zones-map-province" class="form-select mb-3"><option value="">Todas las provincias</option></select>
                    <label for="zones-map-district" class="form-label">Distrito</label>
                    <select id="zones-map-district" class="form-select mb-3"><option value="">Todos los distritos</option></select>

                    <h3 class="crud-zone-section">Estadísticas</h3>
                    <dl class="crud-zones-map-stats">
                        <div><dt>Zonas encontradas</dt><dd id="zones-map-count">0</dd></div>
                        <div><dt>Activas</dt><dd id="zones-map-active">0</dd></div>
                        <div><dt>Total de puntos</dt><dd id="zones-map-points">0</dd></div>
                    </dl>

                    <h3 class="crud-zone-section">Leyenda del mapa</h3>
                    <p class="crud-zones-map-legend"><span class="crud-zones-map-swatch"></span> Zonas activas</p>
                    <p class="crud-zones-map-legend"><span class="crud-zones-map-swatch crud-zones-map-swatch--inactive"></span> Zonas inactivas</p>
                </aside>

                <div class="crud-zones-map-canvas-wrap">
                    <div id="zones-map" role="img" aria-label="Mapa con los límites de las zonas registradas"></div>
                    <div class="crud-zones-map-tools" role="toolbar" aria-label="Herramientas del mapa">
                        <button type="button" id="zones-map-reset" class="crud-zone-tool" title="Mostrar todas las zonas" aria-label="Mostrar todas las zonas">
                            <i class="bi bi-arrows-fullscreen"></i>
                        </button>
                    </div>
                    <p id="zones-map-empty" class="crud-zones-map-empty" hidden>No hay zonas registradas para estos filtros.</p>
                </div>
            </div>

    </div>
@stop

@push('js')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="{{ asset('js/admin/zones-map.js') }}"></script>
    <script>
        window._AdminLTE_Ready(() => ZoneMap.init('#zones-map-page', @json(route('admin.zones.map-data'))));
    </script>
@endpush
