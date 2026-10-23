{{--
    Pantalla única para registrar, editar y ver una zona ($mode = create | edit | view).
    Usa el mismo aspecto que los modales de los demás CRUD (.crud-modal), pero como página,
    porque el mapa necesita espacio. El envío lo hace crud.js (form[data-crud-page]).
--}}
@extends('layouts.admin.crud')

@php
    $isView = $mode === 'view';
    $isEdit = $mode === 'edit';

    $title = match ($mode) {
        'view' => 'Detalle de la zona',
        'edit' => 'Editar zona',
        default => 'Registrar zona',
    };
    $description = match ($mode) {
        'view' => 'Consulta los datos y el límite de la zona en el mapa',
        'edit' => 'Ajusta los datos o mueve los vértices del límite en el mapa',
        default => 'Dibuja el límite de la zona en el mapa y completa sus datos',
    };
@endphp

@section('title', $title . ' | Proyecto RSU')

@section('css')
    @parent
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <link rel="stylesheet" href="https://unpkg.com/@geoman-io/leaflet-geoman-free@2.17.0/dist/leaflet-geoman.css" integrity="sha384-nfYqa/3Xh7kCl9/bO8fCcmqGuhuVWAle+CQgdE/LdgaQiO6fSkKh8C0fLdCVrrQJ" crossorigin=""/>
@stop

@section('crud-content')
    <div class="crud-modal crud-zone-editor">
        <form id="zone-form" method="POST" novalidate
            action="{{ $isEdit ? route('admin.zones.update', $zone) : route('admin.zones.store') }}"
            @unless ($isView) data-crud-page data-redirect="{{ route('admin.zones.index') }}" @endunless>
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="modal-header">
                <div class="crud-modal-heading">
                    <span class="crud-modal-icon" aria-hidden="true">
                        <i class="bi bi-map"></i>
                    </span>
                    <div>
                        <h1 class="modal-title">{{ $title }}</h1>
                        <p class="crud-modal-description">{{ $description }}</p>
                    </div>
                </div>
                <a href="{{ route('admin.zones.index') }}" class="btn-close js-zone-leave" aria-label="Volver al listado"></a>
            </div>

            <div class="crud-zone-editor__body">
                <div class="modal-body crud-zone-editor__form">
                    <h2 class="crud-zone-section">Ubicación</h2>

                    <div class="mb-3">
                        <label for="zone-district" class="form-label">Distrito <span class="text-danger">*</span></label>
                        {{-- Sin name: solo filtra los sectores, lo que se guarda es sector_id. --}}
                        <select id="zone-district" class="form-select" @disabled($isView)>
                            <option value="" disabled @selected(! $zone->sector)>Seleccione un distrito</option>
                            @foreach ($districts as $district)
                                <option value="{{ $district->id }}" @selected((int) $zone->sector?->district_id === $district->id)>
                                    {{ $district->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="zone-sector" class="form-label">Sector <span class="text-danger">*</span></label>
                        <select id="zone-sector" name="sector_id" required class="form-select" disabled>
                            <option value="" selected>Primero selecciona un distrito</option>
                        </select>
                    </div>

                    <h2 class="crud-zone-section">Detalles</h2>

                    <div class="mb-3">
                        <label for="zone-name" class="form-label">Nombre de la zona <span class="text-danger">*</span></label>
                        <input type="text" id="zone-name" name="name" maxlength="100" required class="form-control"
                            value="{{ $zone->name }}" placeholder="Ej. Zona Norte 01" @disabled($isView)>
                    </div>

                    <div class="row g-2">
                        <div class="col-6 mb-3">
                            <label for="zone-area" class="form-label">Área (m²)</label>
                            <input type="text" id="zone-area" class="form-control" readonly tabindex="-1"
                                placeholder="Se calcula del mapa">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label" for="zone-vertices">Límite <span class="text-danger">*</span></label>
                            <input type="text" id="zone-vertices" class="form-control" readonly tabindex="-1">
                            <input type="hidden" id="zone-coordinates" name="coordinates"
                                value="{{ $zone->coordinates ? json_encode($zone->coordinates) : '' }}">
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="zone-description" class="form-label">Descripción</label>
                        <textarea id="zone-description" name="description" rows="3" maxlength="500" class="form-control"
                            placeholder="Notas adicionales de la zona" @disabled($isView)>{{ $zone->description }}</textarea>
                    </div>

                    {{-- Al registrar no se muestra: la zona nace activa. --}}
                    @if ($zone->exists)
                        <div class="mb-1">
                            <label for="zone-status" class="form-label">Estado del registro <span class="text-danger">*</span></label>
                            <select id="zone-status" name="status" required class="form-select" @disabled($isView)>
                                <option value="1" @selected($zone->isActive())>Activo</option>
                                <option value="0" @selected(! $zone->isActive())>Inactivo</option>
                            </select>
                        </div>
                    @endif

                    @if ($isView)
                        <dl class="row mb-0 crud-modal-details">
                            <dt class="col-sm-5">Creación</dt>
                            <dd class="col-sm-7">{{ $zone->created_at?->format('d/m/Y H:i') ?? '-' }}</dd>
                            <dt class="col-sm-5">Actualización</dt>
                            <dd class="col-sm-7">{{ $zone->updated_at?->format('d/m/Y H:i') ?? '-' }}</dd>
                        </dl>
                    @endif
                </div>

                <div class="crud-zone-editor__map">
                    <div id="zone-map" aria-label="Mapa de la zona"></div>

                    <div class="crud-zone-search js-map-overlay">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="search" id="zone-search" class="form-control" placeholder="Buscar ubicación..."
                            aria-label="Buscar ubicación en el mapa">
                    </div>

                    @if ($otherZones->isNotEmpty())
                        <ul class="crud-zone-legend js-map-overlay" aria-label="Leyenda del mapa">
                            <li><span class="crud-zone-legend__swatch"></span> Esta zona</li>
                            <li><span class="crud-zone-legend__swatch crud-zone-legend__swatch--other"></span> Otras zonas activas</li>
                        </ul>
                    @endif

                    @unless ($isView)
                        <div class="crud-zone-tools js-map-overlay" role="toolbar" aria-label="Herramientas del límite">
                            <button type="button" id="zone-tool-draw" class="crud-zone-tool" title="Dibujar límite"
                                aria-label="Dibujar límite">
                                <i class="bi bi-vector-pen"></i>
                            </button>
                            <button type="button" id="zone-tool-edit" class="crud-zone-tool" title="Editar vértices"
                                aria-label="Editar vértices">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button type="button" id="zone-tool-delete" class="crud-zone-tool crud-zone-tool--danger"
                                title="Borrar límite" aria-label="Borrar límite">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>

                        <p id="zone-hint" class="crud-zone-hint js-map-overlay" aria-live="polite"></p>
                    @endunless
                </div>
            </div>

            <div class="modal-footer">
                @if ($isView)
                    <a href="{{ route('admin.zones.index') }}" class="btn btn-light">Volver</a>
                    <a href="{{ route('admin.zones.edit', $zone) }}" class="btn btn-primary">
                        <i class="bi bi-pencil" aria-hidden="true"></i>
                        <span>Editar zona</span>
                    </a>
                @else
                    <a href="{{ route('admin.zones.index') }}" class="btn btn-light js-zone-leave">Cancelar</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        <span>{{ $isEdit ? 'Guardar cambios' : 'Guardar zona' }}</span>
                    </button>
                @endif
            </div>
        </form>
    </div>
@stop

@push('js')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="https://unpkg.com/@geoman-io/leaflet-geoman-free@2.17.0/dist/leaflet-geoman.js" integrity="sha384-7CTDkMmRSjHvjl8ftuwzLq/ogrEnsuNoi3825eH06KuMNWWwcfaNIHol5+I3EAzO" crossorigin=""></script>
    <script>
        window._AdminLTE_Ready(() => {
            const IS_VIEW = @json($isView);
            const districts = @json($districts);
            const sectors = @json($sectors);
            const selectedSectorId = @json($zone->sector_id);
            const initialPoints = @json($zone->coordinates ?? []);
            const otherZones = @json($otherZones);
            const DEFAULT_CENTER = [-6.7622, -79.8415]; // José Leonardo Ortiz, el mismo centro que Monitoreo

            const form = document.getElementById('zone-form');
            const districtSelect = document.getElementById('zone-district');
            const sectorSelect = document.getElementById('zone-sector');
            const areaInput = document.getElementById('zone-area');
            const verticesInput = document.getElementById('zone-vertices');
            const coordinatesInput = document.getElementById('zone-coordinates');
            const hint = document.getElementById('zone-hint');
            const drawButton = document.getElementById('zone-tool-draw');
            const editButton = document.getElementById('zone-tool-edit');
            const deleteButton = document.getElementById('zone-tool-delete');

            // ---------------------------------------------------------------
            // Distrito -> sector
            // ---------------------------------------------------------------

            function fillSectors(districtId, selectedId) {
                const options = sectors.filter((s) => String(s.district_id) === String(districtId));

                sectorSelect.innerHTML = '';
                if (!districtId) {
                    sectorSelect.append(new Option('Primero selecciona un distrito', ''));
                    sectorSelect.disabled = true;
                    return;
                }

                const placeholder = new Option(
                    options.length ? 'Seleccione un sector' : 'Este distrito no tiene sectores activos',
                    '', !selectedId, !selectedId
                );
                placeholder.disabled = true;
                sectorSelect.append(placeholder);
                options.forEach((s) => {
                    const selected = String(s.id) === String(selectedId);
                    sectorSelect.append(new Option(s.name, s.id, selected, selected));
                });
                sectorSelect.disabled = IS_VIEW || options.length === 0;
            }

            fillSectors(districtSelect.value, selectedSectorId);

            // ---------------------------------------------------------------
            // Mapa
            // ---------------------------------------------------------------

            const primary = getComputedStyle(document.documentElement).getPropertyValue('--crud-primary').trim() || '#002448';
            const polygonStyle = { color: primary, weight: 2, dashArray: '6 4', fillColor: primary, fillOpacity: 0.18 };

            const map = L.map('zone-map', { zoomControl: false }).setView(DEFAULT_CENTER, 15);
            L.control.zoom({ position: 'bottomright', zoomInTitle: 'Acercar', zoomOutTitle: 'Alejar' }).addTo(map);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors',
            }).addTo(map);

            // El contenedor cambia de tamaño al terminar de cargar AdminLTE (y al plegar el menú):
            // sin esto Leaflet solo pinta una franja del mapa. Mientras el usuario no lo mueva,
            // se vuelve a encuadrar el polígono para que quede centrado.
            const mapElement = document.getElementById('zone-map');
            let userMovedMap = false;
            ['pointerdown', 'wheel'].forEach((type) => mapElement.addEventListener(type, () => (userMovedMap = true)));
            new ResizeObserver(() => {
                map.invalidateSize();
                const bounds = polygon ? polygon.getBounds() : referenceBounds;
                if (bounds && !userMovedMap) map.fitBounds(bounds, { padding: [40, 40] });
            }).observe(mapElement);

            // Los controles flotantes no deben dibujar vértices ni hacer zoom al usarlos.
            document.querySelectorAll('.js-map-overlay').forEach((el) => {
                L.DomEvent.disableClickPropagation(el);
                L.DomEvent.disableScrollPropagation(el);
            });

            map.pm.setLang('es');
            map.pm.setGlobalOptions({ allowSelfIntersection: false, snappable: true, pathOptions: polygonStyle });

            let polygon = null;
            let isDirty = false;
            let overlappingNames = [];

            const round = (n) => Math.round(n * 1e7) / 1e7;
            const pointsOf = (layer) => layer.getLatLngs()[0].map((p) => [round(p.lat), round(p.lng)]);

            // ---------------------------------------------------------------
            // Otras zonas activas: referencia para dibujar y para evitar superposiciones
            // ---------------------------------------------------------------

            const referenceStyle = { color: '#c0392b', weight: 1.5, fillColor: '#c0392b', fillOpacity: 0.12 };
            const overlapStyle = { color: '#c0392b', weight: 3, fillColor: '#c0392b', fillOpacity: 0.45 };

            // Se pueden usar con el imán del mapa (para que el nuevo límite comparta su borde), pero no se editan.
            const references = otherZones
                .filter((z) => Array.isArray(z.coordinates) && z.coordinates.length >= 3)
                .map((z) => ({
                    ...z,
                    layer: L.polygon(z.coordinates, referenceStyle)
                        .bindTooltip(z.name, { sticky: true, direction: 'top' })
                        .addTo(map),
                }));
            const referenceBounds = references.length
                ? L.featureGroup(references.map((r) => r.layer)).getBounds()
                : null;

            // Misma lógica que Zone::polygonsOverlap() en el servidor: compartir borde o vértice no cuenta.
            const OVERLAP_TOLERANCE = 1e-7; // grados (~1 cm)
            const INWARD_PROBE = 1e-6; // grados (~11 cm)

            const toPlane = (points) => points.map(([lat, lng]) => [Number(lng), Number(lat)]);
            const edgesOf = (poly) => poly.map((p, i) => [p, poly[(i + 1) % poly.length]]);
            const cross = (o, a, b) => (a[0] - o[0]) * (b[1] - o[1]) - (a[1] - o[1]) * (b[0] - o[0]);
            const signedArea = (poly) => edgesOf(poly).reduce((sum, [s, e]) => sum + s[0] * e[1] - e[0] * s[1], 0) / 2;

            function distanceToSegment(p, s, e) {
                const dx = e[0] - s[0];
                const dy = e[1] - s[1];
                const lengthSquared = dx * dx + dy * dy;
                const t = lengthSquared === 0
                    ? 0
                    : Math.max(0, Math.min(1, ((p[0] - s[0]) * dx + (p[1] - s[1]) * dy) / lengthSquared));
                return Math.hypot(p[0] - (s[0] + t * dx), p[1] - (s[1] + t * dy));
            }

            function segmentsCross(p1, p2, q1, q2) {
                const opposite = (u, v) => (u > 0 && v < 0) || (u < 0 && v > 0);
                if (!opposite(cross(q1, q2, p1), cross(q1, q2, p2)) || !opposite(cross(p1, p2, q1), cross(p1, p2, q2))) {
                    return false;
                }
                return ![[p1, q1, q2], [p2, q1, q2], [q1, p1, p2], [q2, p1, p2]]
                    .some(([p, s, e]) => distanceToSegment(p, s, e) <= OVERLAP_TOLERANCE);
            }

            function strictlyInside(p, poly) {
                let inside = false;
                for (const [s, e] of edgesOf(poly)) {
                    if (distanceToSegment(p, s, e) <= OVERLAP_TOLERANCE) return false;
                    if ((s[1] > p[1]) !== (e[1] > p[1]) && p[0] < (e[0] - s[0]) * (p[1] - s[1]) / (e[1] - s[1]) + s[0]) {
                        inside = !inside;
                    }
                }
                return inside;
            }

            function hasPointInside(poly, other) {
                const side = signedArea(poly) > 0 ? 1 : -1;
                return edgesOf(poly).some(([s, e]) => {
                    const dx = e[0] - s[0];
                    const dy = e[1] - s[1];
                    const length = Math.hypot(dx, dy);
                    if (length === 0) return false;
                    const inward = [
                        (s[0] + e[0]) / 2 - dy / length * INWARD_PROBE * side,
                        (s[1] + e[1]) / 2 + dx / length * INWARD_PROBE * side,
                    ];
                    return strictlyInside(s, other) || strictlyInside(inward, other);
                });
            }

            function polygonsOverlap(first, second) {
                const a = toPlane(first);
                const b = toPlane(second);
                if (a.length < 3 || b.length < 3) return false;
                for (const [p1, p2] of edgesOf(a)) {
                    for (const [q1, q2] of edgesOf(b)) {
                        if (segmentsCross(p1, p2, q1, q2)) return true;
                    }
                }
                return hasPointInside(a, b) || hasPointInside(b, a);
            }

            // Resalta las zonas con las que choca el límite y devuelve sus nombres.
            function checkOverlaps(points) {
                const names = [];
                references.forEach((r) => {
                    const overlaps = points.length >= 3 && polygonsOverlap(points, r.coordinates);
                    r.layer.setStyle(overlaps ? overlapStyle : referenceStyle);
                    if (overlaps) names.push(r.name);
                });
                return names;
            }

            // Misma fórmula que Zone::geodesicArea() en el servidor.
            function geodesicArea(points) {
                if (points.length < 3) return 0;
                const rad = Math.PI / 180;
                let area = 0;
                points.forEach(([lat1, lng1], i) => {
                    const [lat2, lng2] = points[(i + 1) % points.length];
                    area += (lng2 - lng1) * rad * (2 + Math.sin(lat1 * rad) + Math.sin(lat2 * rad));
                });
                return Math.abs(area * 6378137 * 6378137 / 2);
            }

            function setHint(text) {
                if (!hint) return;
                hint.textContent = text;
                hint.hidden = !text;
            }

            function refreshTools() {
                if (IS_VIEW) return;
                const isDrawing = map.pm.globalDrawModeEnabled();
                const isEditing = !!polygon && polygon.pm.enabled();

                drawButton.disabled = !!polygon;
                drawButton.classList.toggle('is-active', isDrawing);
                editButton.disabled = !polygon;
                editButton.classList.toggle('is-active', isEditing);
                deleteButton.disabled = !polygon && !isDrawing;

                if (isDrawing) {
                    setHint('Haz clic en el mapa para marcar cada vértice. Cierra el límite haciendo clic en el primer punto.');
                } else if (overlappingNames.length) {
                    setHint('El límite se cruza con otra zona (en rojo intenso). Arrastra los vértices hasta su borde.');
                } else if (isEditing) {
                    setHint('Arrastra los vértices para ajustar el límite. Clic derecho sobre un vértice para quitarlo.');
                } else if (!polygon) {
                    setHint('Pulsa el lápiz para dibujar el límite de la zona.');
                } else {
                    setHint('');
                }
            }

            // Pasa el polígono al formulario: input oculto, área y número de vértices.
            // También avisa al momento si se superpone con otra zona (el servidor lo vuelve a validar al guardar).
            function sync() {
                const points = polygon ? pointsOf(polygon) : [];
                coordinatesInput.value = points.length ? JSON.stringify(points) : '';
                areaInput.value = points.length >= 3
                    ? geodesicArea(points).toLocaleString('es-PE', { maximumFractionDigits: 2 })
                    : '';
                verticesInput.value = points.length ? `${points.length} vértices` : 'Sin dibujar';

                overlappingNames = checkOverlaps(points);
                const feedback = coordinatesInput.nextElementSibling;
                coordinatesInput.classList.toggle('is-invalid', overlappingNames.length > 0);
                feedback.textContent = overlappingNames.length
                    ? `Se superpone con: ${overlappingNames.join(', ')}. Ajusta el límite para que solo compartan el borde.`
                    : '';

                refreshTools();
            }

            function usePolygon(layer) {
                polygon = layer;
                polygon.setStyle(polygonStyle);
                polygon.on('pm:edit', () => {
                    isDirty = true;
                    sync();
                });
                sync();
            }

            function startEditing() {
                polygon.pm.enable({ allowSelfIntersection: false });
                refreshTools();
            }

            if (initialPoints.length >= 3) {
                usePolygon(L.polygon(initialPoints).addTo(map));
                map.fitBounds(polygon.getBounds(), { padding: [40, 40] });
                if (!IS_VIEW) startEditing();
            } else {
                // Zona nueva: se encuadran las zonas existentes para dibujar junto a ellas.
                if (referenceBounds) map.fitBounds(referenceBounds, { padding: [40, 40] });
                sync();
            }

            if (!IS_VIEW) {
                map.on('pm:drawstart pm:drawend', refreshTools);
                map.on('pm:create', (event) => {
                    isDirty = true;
                    usePolygon(event.layer);
                    startEditing();
                });

                drawButton.addEventListener('click', () => {
                    if (map.pm.globalDrawModeEnabled()) {
                        map.pm.disableDraw();
                    } else {
                        map.pm.enableDraw('Polygon', { allowSelfIntersection: false, pathOptions: polygonStyle });
                    }
                });

                editButton.addEventListener('click', () => {
                    if (polygon.pm.enabled()) {
                        polygon.pm.disable();
                        refreshTools();
                    } else {
                        startEditing();
                    }
                });

                deleteButton.addEventListener('click', () => {
                    if (!polygon) {
                        map.pm.disableDraw(); // cancela un dibujo a medias
                        return;
                    }
                    Swal.fire({
                        title: '¿Borrar el límite de la zona?',
                        text: 'Tendrás que volver a dibujarlo antes de guardar.',
                        icon: 'warning',
                        showCancelButton: true,
                        reverseButtons: true,
                        confirmButtonText: 'Sí, borrar',
                        cancelButtonText: 'Cancelar',
                        confirmButtonColor: '#012549',
                        cancelButtonColor: '#6c757d',
                    }).then((result) => {
                        if (!result.isConfirmed) return;
                        polygon.pm.disable();
                        map.removeLayer(polygon);
                        polygon = null;
                        isDirty = true;
                        sync();
                    });
                });
            }

            // ---------------------------------------------------------------
            // Búsqueda de lugares (OpenStreetMap / Nominatim)
            // ---------------------------------------------------------------

            async function goTo(query) {
                if (!query) return false;
                try {
                    const url = 'https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&countrycodes=pe'
                        + '&accept-language=es&q=' + encodeURIComponent(query);
                    const response = await fetch(url, { headers: { Accept: 'application/json' } });
                    const [place] = await response.json();
                    if (!place) return false;
                    const [south, north, west, east] = place.boundingbox.map(Number);
                    map.fitBounds([[south, west], [north, east]], { maxZoom: 17 });
                    return true;
                } catch (e) {
                    return false;
                }
            }

            const searchInput = document.getElementById('zone-search');
            searchInput.addEventListener('keydown', async (event) => {
                if (event.key !== 'Enter') return;
                event.preventDefault(); // no enviar el formulario de la zona
                const found = await goTo(searchInput.value.trim());
                searchInput.classList.toggle('is-invalid', !found);
            });
            searchInput.addEventListener('input', () => searchInput.classList.remove('is-invalid'));

            districtSelect.addEventListener('change', () => {
                fillSectors(districtSelect.value, null);
                // Solo se mueve el mapa si todavía no hay un límite dibujado.
                const district = districts.find((d) => String(d.id) === districtSelect.value);
                if (district && !polygon) {
                    goTo(`${district.name}, ${district.province}, ${district.department}, Perú`);
                }
            });

            // ---------------------------------------------------------------
            // Salir sin guardar
            // ---------------------------------------------------------------

            const markDirty = (event) => {
                if (event.target !== searchInput) isDirty = true;
            };
            form.addEventListener('input', markDirty);
            form.addEventListener('change', markDirty);
            form.addEventListener('crud:saved', () => (isDirty = false));

            document.querySelectorAll('.js-zone-leave').forEach((link) => {
                link.addEventListener('click', (event) => {
                    if (IS_VIEW || !isDirty) return;
                    event.preventDefault();
                    Swal.fire({
                        title: '¿Salir sin guardar?',
                        text: 'Se perderán los cambios y el límite dibujado.',
                        icon: 'warning',
                        showCancelButton: true,
                        reverseButtons: true,
                        confirmButtonText: 'Sí, salir',
                        cancelButtonText: 'Seguir editando',
                        confirmButtonColor: '#012549',
                        cancelButtonColor: '#6c757d',
                    }).then((result) => {
                        if (result.isConfirmed) window.location.href = link.href;
                    });
                });
            });
        });
    </script>
@endpush
