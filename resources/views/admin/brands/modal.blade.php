<x-admin.crud-modal
    id="brand-crud-modal"
    title="Registrar marca"
    icon="bi bi-tag"
    :form-action="route('admin.brands.store')"
    form-id="brand-crud-form"
    title-id="brand-crud-modal-title"
    method-id="brand-crud-method"
    submit-id="brand-modal-submit"
    details-id="brand-modal-details"
>
    <div class="mb-3">
        <label for="brand-modal-name" class="form-label">Nombre de la marca <span class="text-danger">*</span></label>
        <input type="text" id="brand-modal-name" name="name" class="form-control" required>
    </div>
    <div class="mb-3">
        <label for="brand-modal-description" class="form-label">Descripción</label>
        <textarea id="brand-modal-description" name="description" class="form-control" rows="4"></textarea>
    </div>
    <div class="mb-3">
        <label for="brand-modal-status" class="form-label">Estado del registro <span class="text-danger">*</span></label>
        <select id="brand-modal-status" name="status" class="form-select" required>
            <option value="active">Activa</option>
            <option value="inactive">Inactiva</option>
        </select>
    </div>
    <x-slot:details>
        <dt class="col-sm-4">Creación</dt>
        <dd class="col-sm-8" data-detail="created-at"></dd>
        <dt class="col-sm-4">Actualización</dt>
        <dd class="col-sm-8" data-detail="updated-at"></dd>
    </x-slot:details>
</x-admin.crud-modal>

@push('js')
    <script>
        window._AdminLTE_Ready(() => {
            const form = document.getElementById('brand-crud-form');
            const modal = document.getElementById('brand-crud-modal');
            const method = document.getElementById('brand-crud-method');
            const title = document.getElementById('brand-crud-modal-title');
            const submit = document.getElementById('brand-modal-submit');
            const name = document.getElementById('brand-modal-name');
            const description = document.getElementById('brand-modal-description');
            const status = document.getElementById('brand-modal-status');
            const details = document.getElementById('brand-modal-details');

            function setModalMode(data, mode) {
                const isDetail = mode === 'detail';

                title.textContent = mode === 'create'
                    ? 'Registrar marca'
                    : isDetail ? 'Detalle de marca' : 'Editar marca';
                form.action = mode === 'create' ? @json(route('admin.brands.store')) : data.action;
                method.value = mode === 'edit' ? 'PUT' : '';
                name.value = mode === 'create' ? '' : data.name;
                description.value = mode === 'create' ? '' : data.description;
                status.value = mode === 'create' ? 'active' : data.status;
                name.disabled = isDetail;
                description.disabled = isDetail;
                status.disabled = isDetail;
                details.hidden = !isDetail;
                submit.hidden = isDetail;
                submit.innerHTML = mode === 'edit'
                    ? '<i class="bi bi-check-lg"></i> Guardar cambios'
                    : '<i class="bi bi-check-lg"></i> Guardar marca';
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
                        status: 'active',
                    }, 'create');

                    return;
                }

                setModalMode({
                    action: button.dataset.action || '',
                    name: button.dataset.name || '',
                    description: button.dataset.description || '',
                    status: button.dataset.status || 'active',
                    createdAt: button.dataset.createdAt || '',
                    updatedAt: button.dataset.updatedAt || '',
                }, button.classList.contains('js-brand-view') ? 'detail' : 'edit');
            });
        });
    </script>
@endpush
