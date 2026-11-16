{{--
    Modal independiente del modal "crud" genérico: no es un formulario de un solo registro,
    sino varias acciones (subir, marcar principal, eliminar) que se guardan al instante,
    cada una con su propia petición. Por eso no usa <x-admin.crud-modal crud ...>.
--}}
<div class="modal fade" id="vehicle-images-modal" tabindex="-1" aria-labelledby="vehicle-images-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable crud-modal-dialog crud-images-dialog">
        <div class="modal-content crud-modal">
            <div class="modal-header">
                <div class="crud-modal-heading">
                    <span class="crud-modal-icon" aria-hidden="true"><i class="bi bi-images"></i></span>
                    <div>
                        <h2 class="modal-title" id="vehicle-images-modal-title">Gestión de imágenes</h2>
                        <p class="crud-modal-description" id="vehicle-images-modal-subtitle"></p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div id="vehicle-images-dropzone" class="crud-dropzone" tabindex="0" role="button"
                    aria-label="Agregar imágenes">
                    <input type="file" id="vehicle-images-input" accept="image/jpeg,image/png,image/gif,image/webp"
                        multiple class="crud-file-hidden">
                    <i class="bi bi-cloud-arrow-up"></i>
                    <p class="mb-1"><strong>Arrastra y suelta imágenes aquí</strong></p>
                    <p class="crud-modal-description mb-0">o haz clic para seleccionar archivos, o pega una imagen con Ctrl + V. JPG, PNG, GIF o WEBP, máx. 2 MB cada una.</p>
                </div>

                <p id="vehicle-images-limit-msg" class="crud-modal-description mt-2 mb-0" hidden></p>

                <div class="crud-images-grid-wrap mt-3">
                    <p class="crud-modal-description mb-2">
                        <i class="bi bi-star-fill text-warning"></i> clic en la estrella = marcar como principal ·
                        <i class="bi bi-x-circle"></i> eliminar
                    </p>
                    <div id="vehicle-images-grid" class="crud-images-grid"></div>
                    <p id="vehicle-images-empty" class="crud-modal-description text-center py-3">Este vehículo aún no tiene imágenes.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
    (() => {
        const MAX_IMAGES = 8; // debe coincidir con VehicleImageController::MAX_IMAGES_PER_VEHICLE

        const modal = document.getElementById('vehicle-images-modal');
        const subtitle = document.getElementById('vehicle-images-modal-subtitle');
        const dropzone = document.getElementById('vehicle-images-dropzone');
        const input = document.getElementById('vehicle-images-input');
        const grid = document.getElementById('vehicle-images-grid');
        const empty = document.getElementById('vehicle-images-empty');
        const limitMsg = document.getElementById('vehicle-images-limit-msg');

        let vehicleId = null;

        const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
        const urls = {
            store: (id) => `{{ url('admin/vehicles') }}/${id}/images`,
            primary: (id, img) => `{{ url('admin/vehicles') }}/${id}/images/${img}/primary`,
            destroy: (id, img) => `{{ url('admin/vehicles') }}/${id}/images/${img}`,
        };

        function swalOk(msg) { if (window.Swal) Swal.fire({ title: 'Listo', text: msg, icon: 'success', timer: 1400, showConfirmButton: false }); }
        function swalErr(msg) { if (window.Swal) Swal.fire({ title: 'Ocurrió un error', text: msg || 'Inténtalo de nuevo.', icon: 'error' }); }

        function cardHtml(img) {
            return `
                <div class="crud-image-card ${img.is_primary ? 'is-primary' : ''}" data-image-id="${img.id}">
                    <img src="${img.url}" alt="">
                    ${img.is_primary ? '<span class="crud-image-badge">Principal</span>' : ''}
                    <div class="crud-image-actions">
                        <button type="button" class="crud-image-btn crud-image-btn-primary" title="Marcar como principal"
                            ${img.is_primary ? 'disabled' : ''}>
                            <i class="bi ${img.is_primary ? 'bi-star-fill' : 'bi-star'}"></i>
                        </button>
                        <button type="button" class="crud-image-btn crud-image-btn-delete" title="Eliminar">
                            <i class="bi bi-x-circle"></i>
                        </button>
                    </div>
                </div>`;
        }

        function render(images) {
            grid.innerHTML = images.map(cardHtml).join('');
            empty.hidden = images.length > 0;
            const atLimit = images.length >= MAX_IMAGES;
            limitMsg.hidden = !atLimit;
            limitMsg.textContent = `Llegaste al máximo de ${MAX_IMAGES} imágenes para este vehículo.`;
            dropzone.classList.toggle('is-disabled', atLimit);
        }

        modal.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            vehicleId = trigger?.dataset.vehicleId || null;
            subtitle.textContent = trigger?.dataset.vehicleLabel || '';
            let images = [];
            try { images = JSON.parse(trigger?.dataset.images || '[]'); } catch (e) { images = []; }
            render(images);
        });

        dropzone.addEventListener('click', () => { if (!dropzone.classList.contains('is-disabled')) input.click(); });
        dropzone.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') dropzone.click(); });

        ['dragenter', 'dragover'].forEach((evt) => dropzone.addEventListener(evt, (e) => {
            e.preventDefault();
            if (!dropzone.classList.contains('is-disabled')) dropzone.classList.add('is-dragover');
        }));
        ['dragleave', 'drop'].forEach((evt) => dropzone.addEventListener(evt, (e) => {
            e.preventDefault();
            dropzone.classList.remove('is-dragover');
        }));
        dropzone.addEventListener('drop', (e) => {
            if (dropzone.classList.contains('is-disabled')) return;
            uploadFiles(e.dataTransfer?.files);
        });
        input.addEventListener('change', () => { uploadFiles(input.files); input.value = ''; });

        // Pegar imágenes desde el portapapeles (Ctrl + V) mientras el modal está abierto.
        document.addEventListener('paste', (event) => {
            if (!modal.classList.contains('show')) return;

            const files = Array.from(event.clipboardData?.items || [])
                .filter((i) => i.kind === 'file' && i.type.startsWith('image/'))
                .map((i) => i.getAsFile())
                .filter(Boolean);
            if (!files.length) return;

            event.preventDefault();
            uploadFiles(files);
        });

        async function uploadFiles(fileList) {
            const files = Array.from(fileList || []);
            for (const file of files) {
                if (grid.children.length >= MAX_IMAGES) {
                    swalErr(`Llegaste al máximo de ${MAX_IMAGES} imágenes.`);
                    break;
                }
                await uploadOne(file);
            }
        }

        async function uploadOne(file) {
            const formData = new FormData();
            formData.append('image', file);
            formData.append('_token', csrf());

            try {
                const res = await fetch(urls.store(vehicleId), {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                    body: formData,
                });
                const payload = await res.json().catch(() => ({}));
                if (!res.ok || payload.success === false) {
                    swalErr(payload.message || (payload.errors && Object.values(payload.errors)[0]?.[0]));
                    return;
                }
                if (payload.data.is_primary) {
                    grid.querySelectorAll('.crud-image-card').forEach((c) => c.classList.remove('is-primary'));
                }
                grid.insertAdjacentHTML('beforeend', cardHtml(payload.data));
                empty.hidden = true;
                refreshLimitState();
                refreshTableRow();
            } catch (e) {
                swalErr('No se pudo conectar con el servidor.');
            }
        }

        grid.addEventListener('click', async (event) => {
            const card = event.target.closest('.crud-image-card');
            if (!card) return;
            const imageId = card.dataset.imageId;

            if (event.target.closest('.crud-image-btn-primary')) {
                try {
                    const res = await fetch(urls.primary(vehicleId, imageId), {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                        // Laravel simula PATCH/DELETE leyendo "_method" del cuerpo (igual que el resto de crud.js).
                        body: new URLSearchParams({ _token: csrf(), _method: 'PATCH' }),
                    });
                    const payload = await res.json().catch(() => ({}));
                    if (!res.ok || payload.success === false) { swalErr(payload.message); return; }

                    grid.querySelectorAll('.crud-image-card').forEach((c) => {
                        const isThis = c === card;
                        c.classList.toggle('is-primary', isThis);
                        c.querySelector('.crud-image-badge')?.remove();
                        if (isThis) c.insertAdjacentHTML('beforeend', '<span class="crud-image-badge">Principal</span>');
                        const btn = c.querySelector('.crud-image-btn-primary');
                        btn.disabled = isThis;
                        btn.querySelector('i').className = isThis ? 'bi bi-star-fill' : 'bi bi-star';
                    });
                    swalOk('Imagen marcada como principal.');
                    refreshTableRow();
                } catch (e) {
                    swalErr('No se pudo conectar con el servidor.');
                }
                return;
            }

            if (event.target.closest('.crud-image-btn-delete')) {
                if (!window.Swal) { deleteImage(card, imageId); return; }
                const result = await Swal.fire({
                    title: '¿Eliminar esta imagen?',
                    text: 'Esta acción no se puede revertir.',
                    icon: 'warning',
                    showCancelButton: true,
                    reverseButtons: true,
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#012549',
                    cancelButtonColor: '#6c757d',
                });
                if (result.isConfirmed) deleteImage(card, imageId);
            }
        });

        async function deleteImage(card, imageId) {
            try {
                const res = await fetch(urls.destroy(vehicleId, imageId), {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                    body: new URLSearchParams({ _token: csrf(), _method: 'DELETE' }),
                });
                const payload = await res.json().catch(() => ({}));
                if (!res.ok || payload.success === false) { swalErr(payload.message); return; }

                card.remove();
                empty.hidden = grid.children.length > 0;
                refreshLimitState();
                refreshTableRow();
            } catch (e) {
                swalErr('No se pudo conectar con el servidor.');
            }
        }

        function refreshLimitState() {
            const atLimit = grid.children.length >= MAX_IMAGES;
            limitMsg.hidden = !atLimit;
            dropzone.classList.toggle('is-disabled', atLimit);
        }

        // La miniatura y el conteo de imágenes del listado se actualizan recargando esa tabla.
        function refreshTableRow() {
            if (window.jQuery && window.jQuery('#vehicles-table').length) {
                AdminCrud.refreshTable('#vehicles-table');
            }
        }
    })();
</script>
