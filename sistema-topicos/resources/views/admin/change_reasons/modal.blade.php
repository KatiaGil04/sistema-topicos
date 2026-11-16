<x-admin.crud-modal
    id="change-reason-crud-modal"
    title="Nuevo Motivo"
    icon="bi bi-card-list"
    :form-action="route('admin.change-reasons.store')"
    form-id="change-reason-crud-form"
    title-id="change-reason-crud-modal-title"
    method-id="change-reason-crud-method"
    submit-id="change-reason-modal-submit"
    details-id="change-reason-modal-details"
>
    <div class="mb-3">
        <label for="reason-modal-name" class="form-label">
            Nombre <span class="text-danger">*</span>
        </label>
        <input type="text" id="reason-modal-name" name="name" class="form-control"
            placeholder="Nombre del motivo" maxlength="120" required>
    </div>

    <div class="mb-3">
        <label for="reason-modal-description" class="form-label">
            Descripción <span class="text-danger">*</span>
        </label>
        <textarea id="reason-modal-description" name="description" class="form-control" rows="3"
            placeholder="Agregue una descripción" required></textarea>
    </div>
</x-admin.crud-modal>

@push('js')
    <script>
        window._AdminLTE_Ready(() => {
            const form = document.getElementById('change-reason-crud-form');
            const modal = document.getElementById('change-reason-crud-modal');
            const method = document.getElementById('change-reason-crud-method');
            const title = document.getElementById('change-reason-crud-modal-title');
            const submit = document.getElementById('change-reason-modal-submit');
            const nameInput = document.getElementById('reason-modal-name');
            const descInput = document.getElementById('reason-modal-description');

            modal.addEventListener('show.bs.modal', (event) => {
                const button = event.relatedTarget;

                if (button && button.classList.contains('js-reason-edit')) {
                    title.textContent = 'Editar Motivo';
                    form.action = button.dataset.action || '';
                    method.value = 'PUT';
                    nameInput.value = button.dataset.name || '';
                    descInput.value = button.dataset.description || '';
                    submit.innerHTML = '<i class="bi bi-save me-1"></i> Guardar';
                } else {
                    title.textContent = 'Nuevo Motivo';
                    form.action = @json(route('admin.change-reasons.store'));
                    method.value = '';
                    nameInput.value = '';
                    descInput.value = '';
                    submit.innerHTML = '<i class="bi bi-save me-1"></i> Guardar';
                }
            });
        });
    </script>
@endpush

