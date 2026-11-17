<x-admin.crud-modal
    id="incident-type-crud-modal"
    title="Registrar tipo de incidencia"
    icon="bi bi-exclamation-triangle"
    :form-action="route('admin.incident-types.store')"
    form-id="incident-type-crud-form"
    title-id="incident-type-crud-modal-title"
    method-id="incident-type-crud-method"
    submit-id="incident-type-modal-submit"
    details-id="incident-type-modal-details"
>
    <div class="mb-3">
        <label for="type-modal-name" class="form-label">
            Nombre del tipo de incidencia <span class="text-danger">*</span>
        </label>
        <input type="text" id="type-modal-name" name="name" class="form-control"
            placeholder="Ej: Avería mecánica, Acceso bloqueado" maxlength="100" required>
        <div class="form-text">Debe ser un nombre único y descriptivo.</div>
    </div>

    <div class="mb-3">
        <label for="type-modal-description" class="form-label">Descripción</label>
        <textarea id="type-modal-description" name="description" class="form-control" rows="3"
            placeholder="Detalles adicionales sobre este tipo de incidencia"></textarea>
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="type-modal-urgency" class="form-label">Urgencia sugerida (opcional)</label>
            <select id="type-modal-urgency" name="suggested_urgency" class="form-select">
                <option value="">-- Sin urgencia fijada --</option>
                <option value="baja">Baja</option>
                <option value="media">Media</option>
                <option value="alta">Alta</option>
                <option value="critica">Crítica</option>
            </select>
        </div>

        <div class="col-md-6 mb-3">
            <label for="type-modal-status" class="form-label">
                Estado <span class="text-danger">*</span>
            </label>
            <select id="type-modal-status" name="status" class="form-select" required>
                <option value="active">Activo</option>
                <option value="inactive">Inactivo</option>
            </select>
        </div>
    </div>

    <x-slot:details>
        <dt class="col-sm-4">Urgencia sugerida</dt>
        <dd class="col-sm-8" data-detail="urgency">-</dd>
        <dt class="col-sm-4">Creación</dt>
        <dd class="col-sm-8" data-detail="created-at"></dd>
        <dt class="col-sm-4">Actualización</dt>
        <dd class="col-sm-8" data-detail="updated-at"></dd>
    </x-slot:details>
</x-admin.crud-modal>

@push('js')
    <script>
        window._AdminLTE_Ready(() => {
            const form = document.getElementById('incident-type-crud-form');
            const modal = document.getElementById('incident-type-crud-modal');
            const method = document.getElementById('incident-type-crud-method');
            const title = document.getElementById('incident-type-crud-modal-title');
            const submit = document.getElementById('incident-type-modal-submit');
            const name = document.getElementById('type-modal-name');
            const description = document.getElementById('type-modal-description');
            const urgency = document.getElementById('type-modal-urgency');
            const status = document.getElementById('type-modal-status');
            const details = document.getElementById('incident-type-modal-details');

            const urgencyLabels = {
                'baja': 'Baja',
                'media': 'Media',
                'alta': 'Alta',
                'critica': 'Crítica'
            };

            function setModalMode(data, mode) {
                const isDetail = mode === 'detail';

                title.textContent = mode === 'create'
                    ? 'Registrar tipo de incidencia'
                    : isDetail ? 'Detalle del tipo de incidencia' : 'Editar tipo de incidencia';

                form.action = mode === 'create'
                    ? @json(route('admin.incident-types.store'))
                    : data.action;

                method.value = mode === 'edit' ? 'PUT' : '';
                name.value = mode === 'create' ? '' : data.name;
                description.value = mode === 'create' ? '' : data.description;
                urgency.value = mode === 'create' ? '' : data.urgency;
                status.value = mode === 'create' ? 'active' : data.status;

                name.disabled = isDetail;
                description.disabled = isDetail;
                urgency.disabled = isDetail;
                status.disabled = isDetail;

                details.hidden = !isDetail;
                submit.hidden = isDetail;

                submit.innerHTML = mode === 'edit'
                    ? '<i class="bi bi-check-lg"></i> Guardar cambios'
                    : '<i class="bi bi-check-lg"></i> Guardar tipo';

                const urgencyText = urgencyLabels[data.urgency] || 'No definida';
                details.querySelector('[data-detail="urgency"]').textContent = urgencyText;
                details.querySelector('[data-detail="created-at"]').textContent = data.createdAt || '-';
                details.querySelector('[data-detail="updated-at"]').textContent = data.updatedAt || '-';
            }

            modal.addEventListener('show.bs.modal', (event) => {
                const button = event.relatedTarget;

                if (button.classList.contains('crud-header__button')) {
                    setModalMode({
                        action: '',
                        name: '',
                        description: '',
                        urgency: '',
                        status: 'active',
                    }, 'create');
                    return;
                }

                setModalMode({
                    action: button.dataset.action || '',
                    name: button.dataset.name || '',
                    description: button.dataset.description || '',
                    urgency: button.dataset.urgency || '',
                    status: button.dataset.status || 'active',
                    createdAt: button.dataset.createdAt || '',
                    updatedAt: button.dataset.updatedAt || '',
                }, button.classList.contains('js-type-view') ? 'detail' : 'edit');
            });
        });
    </script>
@endpush
