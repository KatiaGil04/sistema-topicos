(function () {
    'use strict';

    function init(selector, dataUrl) {
        const page = document.querySelector(selector);
        if (!page) return;

        const department = page.querySelector('#zones-map-department');
        const province = page.querySelector('#zones-map-province');
        const district = page.querySelector('#zones-map-district');
        const summary = page.querySelector('#zones-map-summary');
        const empty = page.querySelector('#zones-map-empty');
        let map;
        let layers;
        let zones = [];

        function optionList(select, values, allLabel) {
            const selected = select.value;
            select.replaceChildren(new Option(allLabel, ''));
            values.sort((a, b) => a.label.localeCompare(b.label, 'es'))
                .forEach(({ value, label }) => select.add(new Option(label, value)));
            select.value = values.some((item) => item.value === selected) ? selected : '';
        }

        function uniqueOptions(rows, valueField, labelField = valueField) {
            return [...new Map(rows.filter((row) => row[valueField])
                .map((row) => [String(row[valueField]), {
                    value: String(row[valueField]), label: String(row[labelField] || row[valueField]),
                }])).values()];
        }

        function fillLocationFilters() {
            optionList(department, uniqueOptions(zones, 'department'), 'Todos los departamentos');
            optionList(province, uniqueOptions(zones.filter((zone) =>
                !department.value || zone.department === department.value), 'province'), 'Todas las provincias');
            optionList(district, uniqueOptions(zones.filter((zone) =>
                (!department.value || zone.department === department.value)
                && (!province.value || zone.province === province.value)),
            'district_id', 'district_name'), 'Todos los distritos');
        }

        function visibleZones() {
            return zones.filter((zone) =>
                (!department.value || zone.department === department.value)
                && (!province.value || zone.province === province.value)
                && (!district.value || String(zone.district_id) === district.value));
        }

        function popupContent(zone) {
            const content = document.createElement('div');
            const title = document.createElement('strong');
            const details = document.createElement('p');
            const description = document.createElement('p');
            title.textContent = zone.name;
            details.textContent = `${zone.status === 1 ? 'Activa' : 'Inactiva'} · ${zone.coordinates.length} puntos · ${zone.district_name || 'Sin distrito'}`;
            details.className = 'mb-1';
            content.append(title, details);
            if (zone.description) {
                description.textContent = zone.description;
                description.className = 'mb-0';
                content.append(description);
            }
            return content;
        }

        function fitVisible() {
            const bounds = layers.getBounds();
            if (bounds.isValid()) {
                map.fitBounds(bounds, { padding: [32, 32], maxZoom: 16 });
            } else {
                map.setView([-6.7622, -79.8415], 13);
            }
        }

        function render() {
            if (!map) return;
            layers.clearLayers();
            const visible = visibleZones();
            let active = 0;
            let points = 0;

            visible.forEach((zone) => {
                if (zone.status === 1) active++;
                points += zone.coordinates.length;
                if (zone.coordinates.length < 3) return;

                const color = zone.status === 1 ? '#279b50' : '#8393a6';
                L.polygon(zone.coordinates, {
                    color,
                    weight: 3,
                    fillColor: color,
                    fillOpacity: zone.status === 1 ? 0.2 : 0.1,
                    dashArray: zone.status === 1 ? null : '6 5',
                }).bindPopup(popupContent(zone)).addTo(layers);
            });

            page.querySelector('#zones-map-count').textContent = visible.length;
            page.querySelector('#zones-map-active').textContent = active;
            page.querySelector('#zones-map-points').textContent = points;
            summary.textContent = `${visible.length} ${visible.length === 1 ? 'zona encontrada' : 'zonas encontradas'} en esta ubicación`;
            empty.hidden = visible.length !== 0;
            fitVisible();
        }

        function ensureMap() {
            if (map || !window.L) return;
            map = L.map(page.querySelector('#zones-map'), { zoomControl: false }).setView([-6.7622, -79.8415], 13);
            L.control.zoom({ position: 'bottomright', zoomInTitle: 'Acercar', zoomOutTitle: 'Alejar' }).addTo(map);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors',
            }).addTo(map);
            layers = L.featureGroup().addTo(map);
        }

        async function loadZones() {
            ensureMap();
            if (!map) {
                summary.textContent = 'No se pudo cargar el mapa.';
                return;
            }
            requestAnimationFrame(() => map.invalidateSize());
            summary.textContent = 'Cargando zonas…';
            try {
                const response = await fetch(dataUrl, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('No se pudieron consultar las zonas.');
                const payload = await response.json();
                zones = payload.data || [];
                fillLocationFilters();
                render();
            } catch (error) {
                summary.textContent = error.message || 'No se pudieron cargar las zonas.';
                empty.hidden = false;
                empty.textContent = 'No se pudieron cargar las zonas. Recarga la página para intentar nuevamente.';
            }
        }

        department.addEventListener('change', () => {
            fillLocationFilters();
            render();
        });
        province.addEventListener('change', () => {
            fillLocationFilters();
            render();
        });
        district.addEventListener('change', render);
        page.querySelector('#zones-map-reset').addEventListener('click', () => {
            department.value = '';
            province.value = '';
            district.value = '';
            fillLocationFilters();
            render();
        });

        loadZones();
    }

    window.ZoneMap = { init };
})();
