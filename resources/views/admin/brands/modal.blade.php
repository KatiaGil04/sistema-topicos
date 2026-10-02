<x-admin.crud-modal
    id="brand-modal"
    crud
    icon="bi bi-tag"
    title="Registrar marca"
    edit-title="Editar marca"
    detail-title="Detalle de marca"
    submit-text="Guardar marca"
    edit-submit-text="Guardar cambios"
    :form-action="route('admin.brands.store')"
>
    <div class="mb-3">
        <label for="brand-logo-input" class="form-label">Logo</label>
        <div class="crud-logo-field">
            <button type="button" id="brand-logo-trigger" class="crud-logo-preview" aria-label="Elegir imagen">
                <img id="brand-logo-preview-img" src="" alt="" hidden>
                <i id="brand-logo-placeholder-icon" class="bi bi-image"></i>
            </button>
            <div>
                <input type="file" id="brand-logo-input" name="logo" accept="image/png,image/jpeg,image/webp" class="crud-file-hidden">
                <p class="crud-modal-description mb-1">Opcional. JPG, PNG o WEBP, máx. 2 MB.</p>
                <button type="button" id="brand-logo-clear" class="btn btn-sm btn-outline-secondary" hidden>
                    Quitar imagen seleccionada
                </button>
            </div>
        </div>
    </div>

    <div class="mb-3">
        <label for="brand-name" class="form-label">Nombre de la marca <span class="text-danger">*</span></label>
        <input type="text" id="brand-name" name="name" maxlength="100" required class="form-control"
            placeholder="Nombre de la marca">
    </div>

    <div class="mb-3">
        <label for="brand-description" class="form-label">Descripción</label>
        <textarea id="brand-description" name="description" rows="3" maxlength="500" class="form-control"
            placeholder="Agregue una descripción"></textarea>
    </div>

    <div class="mb-1">
        <label for="brand-status" class="form-label">Estado del registro <span class="text-danger">*</span></label>
        <select id="brand-status" name="status" required class="form-select">
            <option value="active" selected>Activa</option>
            <option value="inactive">Inactiva</option>
        </select>
    </div>

    <x-slot:details>
        <dt class="col-sm-4">Creación</dt>
        <dd class="col-sm-8" data-detail="created_at_full"></dd>
        <dt class="col-sm-4">Actualización</dt>
        <dd class="col-sm-8" data-detail="updated_at_full"></dd>
    </x-slot:details>
</x-admin.crud-modal>

<script>
    (() => {
        const modal = document.getElementById('brand-modal');
        const input = document.getElementById('brand-logo-input');
        const trigger = document.getElementById('brand-logo-trigger');
        const img = document.getElementById('brand-logo-preview-img');
        const icon = document.getElementById('brand-logo-placeholder-icon');
        const clearBtn = document.getElementById('brand-logo-clear');

        const showImage = (src) => {
            if (src) {
                img.src = src;
                img.hidden = false;
                icon.hidden = true;
            } else {
                img.hidden = true;
                img.src = '';
                icon.hidden = false;
            }
        };

        trigger.addEventListener('click', () => { if (!input.disabled) input.click(); });

        input.addEventListener('change', () => {
            const file = input.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (e) => showImage(e.target.result);
            reader.readAsDataURL(file);
            clearBtn.hidden = false;
        });

        clearBtn.addEventListener('click', () => {
            input.value = '';
            clearBtn.hidden = true;
            showImage(modal.dataset.currentLogo || '');
        });

        modal.addEventListener('show.bs.modal', (event) => {
            let record = {};
            try {
                record = JSON.parse((event.relatedTarget && event.relatedTarget.dataset.record) || '{}');
            } catch (e) {
                record = {};
            }
            modal.dataset.currentLogo = record.logo_url || '';
            clearBtn.hidden = true;
            showImage(record.logo_url || '');
        });


        modal.addEventListener('paste', (event) => {
            // No interceptar si el usuario está pegando texto en Nombre o Descripción.
            const active = document.activeElement;
            const isTextField = active && (active.tagName === 'TEXTAREA'
                || (active.tagName === 'INPUT' && active.type === 'text'));
            if (isTextField || input.disabled) return;

            const item = Array.from(event.clipboardData?.items || [])
                .find((i) => i.kind === 'file' && i.type.startsWith('image/'));
            if (!item) return;

            event.preventDefault();

            const file = item.getAsFile();
            if (!file) return;

            // Los input[type=file] no se llenan con "input.value = archivo" por seguridad;
            // DataTransfer es el único camino para asignarle un archivo "a mano" desde JS.
            const transfer = new DataTransfer();
            transfer.items.add(new File([file], `logo-pegado.${file.type.split('/')[1] || 'png'}`, { type: file.type }));
            input.files = transfer.files;
            input.dispatchEvent(new Event('change'));
        });

    })();
</script>
