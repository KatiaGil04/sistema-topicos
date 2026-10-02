<x-admin.crud-modal
    id="vehicle-modal"
    crud
    icon="bi bi-truck-front"
    title="Registrar vehículo"
    edit-title="Editar vehículo"
    detail-title="Detalle del vehículo"
    submit-text="Guardar vehículo"
    edit-submit-text="Guardar cambios"
    :form-action="route('admin.vehicles.store')"
>
    <div class="row g-2">
        <div class="col-6 mb-3">
            <label for="veh-code" class="form-label">Código <span class="text-danger">*</span></label>
            <input type="text" id="veh-code" name="code" maxlength="50" required class="form-control"
                placeholder="Ej. VEH-001">
        </div>
        <div class="col-6 mb-3">
            <label for="veh-type" class="form-label">Tipo <span class="text-danger">*</span></label>
            <select id="veh-type" name="vehicle_type_id" required class="form-select">
                <option value="" disabled selected>Seleccione un tipo</option>
                @foreach ($types as $type)
                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="mb-3">
        <label for="veh-name" class="form-label">Nombre del vehículo <span class="text-danger">*</span></label>
        <input type="text" id="veh-name" name="name" maxlength="100" required class="form-control"
            placeholder="Ej. Vehículo 01">
    </div>

    <div class="row g-2">
        <div class="col-6 mb-3">
            <label for="veh-plate" class="form-label">Placa <span class="text-danger">*</span></label>
            <input type="text" id="veh-plate" name="plate" maxlength="10" required class="form-control"
                placeholder="Ej. ABC-123">
        </div>
        <div class="col-6 mb-3">
            <label for="veh-year" class="form-label">Año <span class="text-danger">*</span></label>
            <input type="number" id="veh-year" name="year" min="1990" max="{{ date('Y') + 1 }}" required
                class="form-control" placeholder="Ej. {{ date('Y') }}">
        </div>
    </div>

    <div class="row g-2">
        <div class="col-6 mb-3">
            <label for="veh-color" class="form-label">Color <span class="text-danger">*</span></label>
            <select id="veh-color" name="color_id" required class="form-select">
                <option value="" disabled selected>Seleccione un color</option>
                @foreach ($colors as $color)
                    <option value="{{ $color->id }}">{{ $color->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 mb-3">
            <label for="veh-brand" class="form-label">Marca <span class="text-danger">*</span></label>
            <select id="veh-brand" name="brand_id" required class="form-select">
                <option value="" disabled selected>Seleccione una marca</option>
                @foreach ($brands as $brand)
                    <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="mb-3">
        <label for="veh-model" class="form-label">Modelo <span class="text-danger">*</span></label>
        <select id="veh-model" name="vehicle_model_id" required class="form-select" disabled>
            <option value="" selected>Primero selecciona una marca</option>
        </select>
    </div>

    <div class="row g-2">
        <div class="col-6 mb-3">
            <label for="veh-cargo" class="form-label">Capacidad de carga (Tn) <span class="text-danger">*</span></label>
            <input type="number" id="veh-cargo" name="cargo_capacity_tn" min="0" max="9999.99" step="0.01" required
                class="form-control" placeholder="Ej. 9.50">
        </div>
        <div class="col-6 mb-3">
            <label for="veh-fuel" class="form-label">Capacidad de combustible (L) <span class="text-danger">*</span></label>
            <input type="number" id="veh-fuel" name="fuel_capacity_l" min="0" max="9999.99" step="0.01" required
                class="form-control" placeholder="Ej. 60">
        </div>
    </div>

    <div class="row g-2">
        <div class="col-6 mb-3">
            <label for="veh-compaction" class="form-label">Capacidad de compactación (Tn) <span class="text-danger">*</span></label>
            <input type="number" id="veh-compaction" name="compaction_capacity_tn" min="0" max="9999.99" step="0.01" required
                class="form-control" placeholder="Ej. 18">
        </div>
        <div class="col-6 mb-3">
            <label for="veh-passengers" class="form-label">Capacidad de personas <span class="text-danger">*</span></label>
            <input type="number" id="veh-passengers" name="passenger_capacity" min="1" max="50" step="1" required
                class="form-control" placeholder="Ej. 3">
        </div>
    </div>

    <div class="mb-3">
        <label for="veh-description" class="form-label">Descripción</label>
        <textarea id="veh-description" name="description" rows="2" maxlength="500" class="form-control"
            placeholder="Observaciones del vehículo"></textarea>
    </div>

    <div class="mb-1">
        <label for="veh-status" class="form-label">Estado del registro <span class="text-danger">*</span></label>
        <select id="veh-status" name="status" required class="form-select">
            <option value="active" selected>Activo</option>
            <option value="inactive">Inactivo</option>
        </select>
    </div>

    <x-slot:details>
        <dt class="col-sm-4">Tipo</dt>
        <dd class="col-sm-8" data-detail="type_name"></dd>
        <dt class="col-sm-4">Marca / Modelo</dt>
        <dd class="col-sm-8" data-detail="brand_name"></dd>
        <dt class="col-sm-4">Color</dt>
        <dd class="col-sm-8" data-detail="color_name"></dd>
        <dt class="col-sm-4">Creación</dt>
        <dd class="col-sm-8" data-detail="created_at_full"></dd>
        <dt class="col-sm-4">Actualización</dt>
        <dd class="col-sm-8" data-detail="updated_at_full"></dd>
    </x-slot:details>
</x-admin.crud-modal>

<script>
    (() => {
        const modal = document.getElementById('vehicle-modal');
        const brandSelect = document.getElementById('veh-brand');
        const modelSelect = document.getElementById('veh-model');

        function fillModels(brandId, selectedModelId) {
            const models = (window.VEHICLE_MODELS_BY_BRAND && window.VEHICLE_MODELS_BY_BRAND[brandId]) || [];

            modelSelect.innerHTML = '';
            modelSelect.disabled = !brandId || models.length === 0;

            if (!brandId) {
                modelSelect.append(new Option('Primero selecciona una marca', ''));
                return;
            }
            if (models.length === 0) {
                modelSelect.append(new Option('Esta marca no tiene modelos activos', ''));
                return;
            }

            modelSelect.append(new Option('Seleccione un modelo', '', !selectedModelId, !selectedModelId));
            modelSelect.firstChild.disabled = true;
            models.forEach((m) => {
                const selected = String(m.id) === String(selectedModelId);
                modelSelect.append(new Option(m.name, m.id, selected, selected));
            });
        }

        brandSelect.addEventListener('change', () => fillModels(brandSelect.value, null));

        // 'shown.bs.modal' se dispara DESPUÉS de que crud.js ya rellenó brand_id/vehicle_model_id
        // (en 'show.bs.modal'), así que acá reconstruimos el select de modelo con el valor correcto.
        modal.addEventListener('shown.bs.modal', (event) => {
            let record = {};
            try {
                record = JSON.parse((event.relatedTarget && event.relatedTarget.dataset.record) || '{}');
            } catch (e) {
                record = {};
            }

            fillModels(brandSelect.value || '', record.vehicle_model_id || null);
            if (brandSelect.disabled) modelSelect.disabled = true;
        });
    })();
</script>
