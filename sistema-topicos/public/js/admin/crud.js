/**
 * Comportamiento compartido de los CRUD con modal del panel admin — versión asíncrona.
 *
 * Modal genérico (<x-admin.crud-modal crud ...>):
 *   - Botones que lo abren: data-bs-toggle="modal" data-bs-target="#id"
 *       data-crud-mode="view|edit"   (sin este atributo se abre en modo crear)
 *       data-record='{"campo":"valor"}'  valores que rellenan los campos por su atributo name
 *       data-action="/ruta/update"   solo en modo editar
 *   - Los campos con name que empieza por "_" (_token, _method...) se ignoran.
 *   - Los campos <input type="file"> NUNCA se rellenan con record[name] (el navegador lo
 *     impide por seguridad): si el módulo necesita mostrar algo (ej. una vista previa de
 *     imagen), hazlo en un script propio escuchando "show.bs.modal" en ese modal.
 *   - Elementos con data-detail="campo" se rellenan en modo ver.
 *
 * Envío: el formulario del modal se manda con fetch (FormData), sin recargar la página.
 *   - 2xx con JSON {success, message, data} -> cierra el modal, SweetAlert de éxito,
 *     refresca la tabla (AdminCrud.refreshTable) y dispara el evento "crud:saved" en el modal.
 *   - 422 con JSON {message, errors: {campo: [...]}} -> pinta errores bajo cada campo.
 *   - Cualquier otro error -> SweetAlert de error con el mensaje recibido o uno genérico.
 *
 * Confirmación: <form data-confirm data-confirm-title data-confirm-text data-confirm-button>
 *   también se envía por fetch; úsalo para activar/desactivar o eliminar sin recargar.
 *
 * Formularios de página completa (crear/editar fuera de un modal, ej. Zonas con su mapa):
 *   <form data-crud-page data-redirect="/ruta/listado"> se envía igual que el modal (fetch + errores
 *   bajo cada campo con 422) y, al guardar, muestra el SweetAlert de éxito y vuelve a data-redirect.
 *
 * Listados: AdminCrud.initListing({...}) arma un DataTable con fuente AJAX (ver documentación
 * en la función) para que crear/editar/activar sólo repinten esa tabla, nunca la página entera.
 *
 * Imágenes del listado: cualquier <img class="crud-logo-thumb"> se amplía al hacer clic (SweetAlert2).
 *   Atributos opcionales: data-zoom-title (título) y data-zoom-gallery (JSON con las URL de todas
 *   las imágenes del registro; si hay más de una se muestran miniaturas para cambiar de imagen).
 */
(function () {
    'use strict';

    const ready = (fn) => {
        if (typeof window._AdminLTE_Ready === 'function') {
            window._AdminLTE_Ready(fn);
        } else {
            document.addEventListener('DOMContentLoaded', fn);
        }
    };

    const csrfToken = () =>
        document.querySelector('meta[name="csrf-token"]')?.content ||
        document.querySelector('input[name="_token"]')?.value ||
        '';

    function swalSuccess(message) {
        if (window.Swal) {
            window.Swal.fire({ title: 'Proceso exitoso', text: message, icon: 'success' });
        }
    }

    function swalError(message) {
        if (window.Swal) {
            window.Swal.fire({ title: 'Ocurrió un error', text: message || 'Inténtalo de nuevo.', icon: 'error' });
        }
    }

    // ---------------------------------------------------------------------
    // Modal genérico: configurar según el modo (crear / editar / ver)
    // ---------------------------------------------------------------------

    function dataFields(form) {
        return Array.from(form.elements).filter((el) =>
            el.name && !el.name.startsWith('_') && el.type !== 'submit' && el.type !== 'button'
        );
    }

    function getDeepValue(obj, path) {
        if (!obj || !path) return undefined;
        return path.split('.').reduce((acc, part) => (acc && acc[part] !== undefined ? acc[part] : undefined), obj);
    }

    function clearErrors(form) {
        form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        form.querySelectorAll('.invalid-feedback[data-server-error]').forEach((el) => {
            el.textContent = '';
            el.style.display = '';
        });
    }

    function paintErrors(form, errors) {
        Object.entries(errors || {}).forEach(([field, messages]) => {
            const input = form.elements.namedItem(field);
            if (!input) return;
            input.classList.add('is-invalid');
            let feedback = input.closest('.mb-3, .mb-1, .col-12, .col-md-6')?.querySelector('.invalid-feedback');
            if (!feedback) {
                feedback = document.createElement('div');
                feedback.className = 'invalid-feedback';
                const target = input.nextElementSibling?.classList.contains('select2-container')
                    ? input.nextElementSibling
                    : input;
                target.insertAdjacentElement('afterend', feedback);
            }
            feedback.dataset.serverError = '1';
            feedback.textContent = Array.isArray(messages) ? messages[0] : messages;
            feedback.style.display = 'block';
        });
    }

    function configure(modal, { mode, record = {}, action, keepErrors = false }) {
        const form = modal.querySelector('form');
        const d = modal.dataset;
        const isView = mode === 'view';
        const isEdit = mode === 'edit';

        form.reset();
        if (!keepErrors) clearErrors(form);

        dataFields(form).forEach((el) => {
            if (el.type !== 'file' && Object.prototype.hasOwnProperty.call(record, el.name)) {
                el.value = record[el.name] ?? '';
            }
            el.disabled = isView;
        });

        // Sincronizar Select2 u otros selects personalizados
        if (window.jQuery) {
            window.jQuery(form).find('select').each(function () {
                const $s = window.jQuery(this);
                if ($s.hasClass('select2-hidden-accessible')) {
                    $s.prop('disabled', isView).trigger('change.select2');
                }
            });
        }

        // Bloques que no aplican al crear (ej. estado): se ocultan y sus campos no se envían.
        form.querySelectorAll('[data-crud-hide-on-create]').forEach((block) => {
            const isCreate = !isView && !isEdit;
            block.hidden = isCreate;
            block.querySelectorAll('input, select, textarea').forEach((el) => {
                el.disabled = isCreate || isView;
            });
        });

        form.action = action || d.storeAction;
        form.dataset.crudId = record.id || '';

        const method = form.querySelector('input[name="_method"]');
        if (method) {
            method.value = 'PUT';
            method.disabled = !isEdit;
        }

        const title = modal.querySelector('.modal-title');
        if (title) title.textContent = isView ? d.detailTitle : isEdit ? d.editTitle : d.createTitle;

        const submit = form.querySelector('button[type="submit"]');
        if (submit) {
            submit.hidden = isView;
            submit.disabled = false;
            const label = submit.querySelector('.js-submit-label');
            if (label) label.textContent = isEdit ? d.submitEdit : d.submitCreate;
        }

        const details = modal.querySelector('.crud-modal-details');
        if (details) {
            details.hidden = !isView;
            details.querySelectorAll('[data-detail]').forEach((el) => {
                const val = getDeepValue(record, el.dataset.detail);
                el.textContent = (val !== undefined && val !== null && val !== '') ? val : '-';
            });
        }
    }

    function initSelect2InModal(modal) {
        if (!window.jQuery || !window.jQuery.fn.select2) return;
        window.jQuery(modal).find('select.select2, select[data-select2]').each(function () {
            const $select = window.jQuery(this);
            if ($select.hasClass('select2-hidden-accessible')) return;

            $select.select2({
                dropdownParent: window.jQuery(modal),
                width: '100%',
                placeholder: $select.data('placeholder') || $select.find('option:first').text() || 'Seleccione...',
                allowClear: Boolean($select.data('allow-clear')),
                language: {
                    noResults: () => 'No se encontraron resultados',
                    searching: () => 'Buscando...'
                }
            });
        });
    }

    function initModal(modal) {
        initSelect2InModal(modal);

        modal.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            let record = {};
            try {
                record = JSON.parse((trigger && trigger.dataset.record) || '{}');
            } catch (e) {
                record = {};
            }

            configure(modal, {
                mode: (trigger && trigger.dataset.crudMode) || 'create',
                record,
                action: trigger && trigger.dataset.action,
            });
        });

        modal.addEventListener('shown.bs.modal', () => {
            initSelect2InModal(modal);

            const first = modal.querySelector(
                'input:not([type="hidden"]):not(:disabled), textarea:not(:disabled), select:not(:disabled)'
            );
            if (first) {
                if (window.jQuery && window.jQuery(first).hasClass('select2-hidden-accessible')) {
                    window.jQuery(first).data('select2')?.$container?.find('.select2-selection').focus();
                } else {
                    first.focus();
                }
            }
        });

        modal.addEventListener('hidden.bs.modal', () => {
            if (window.jQuery && window.jQuery.fn.select2) {
                window.jQuery(modal).find('select.select2-hidden-accessible').select2('close');
            }
        });
    }

    // ---------------------------------------------------------------------
    // Envío asíncrono de los formularios del modal
    // ---------------------------------------------------------------------

    async function submitCrudForm(form) {
        const modal = form.closest('[data-crud-modal]');
        const submit = form.querySelector('button[type="submit"]');
        const method = form.elements.namedItem('_method');
        const isEdit = method && !method.disabled;

        clearErrors(form);
        if (submit) submit.disabled = true;

        const formData = new FormData(form);
        formData.set('_method', isEdit ? 'PUT' : 'POST');

        try {
            const res = await fetch(form.action, {
                method: 'POST', // Laravel lee _method para simular PUT con multipart/form-data.
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                body: formData,
            });

            const payload = await res.json().catch(() => ({}));

            if (res.status === 422) {
                paintErrors(form, payload.errors);
                return;
            }

            if (!res.ok || payload.success === false) {
                swalError(payload.message);
                return;
            }

            if (modal && window.bootstrap) {
                window.bootstrap.Modal.getOrCreateInstance(modal).hide();
            }
            swalSuccess(payload.message || 'Guardado correctamente.');

            const table = form.closest('.crud-table-card')?.querySelector('table.dataTable')
                || document.querySelector('table.dataTable');
            if (table && window.jQuery) window.jQuery(table).DataTable().ajax.reload(null, false);

            modal?.dispatchEvent(new CustomEvent('crud:saved', { detail: payload.data }));
        } catch (err) {
            swalError('No se pudo conectar con el servidor.');
        } finally {
            if (submit) submit.disabled = false;
        }
    }

    document.addEventListener('submit', (event) => {
        const form = event.target.closest('[data-crud-modal] form');
        if (!form) return;
        event.preventDefault();
        submitCrudForm(form);
    });

    // Confirmación con SweetAlert2 para formularios marcados con data-confirm (activar/desactivar, eliminar).
    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-confirm]');
        if (!form) return;
        event.preventDefault();

        const run = () => submitConfirmForm(form);

        if (!window.Swal) {
            run();
            return;
        }

        window.Swal.fire({
            title: form.dataset.confirmTitle || '¿Está seguro?',
            text: form.dataset.confirmText || '',
            icon: 'warning',
            showCancelButton: true,
            reverseButtons: true,
            confirmButtonText: form.dataset.confirmButton || 'Sí, continuar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#012549',
            cancelButtonColor: '#6c757d',
        }).then((result) => {
            if (result.isConfirmed) run();
        });
    });

    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-crud-page]');
        if (!form) return;
        event.preventDefault();
        submitPageForm(form);
    });

    async function submitPageForm(form) {
        const submit = form.querySelector('button[type="submit"]');

        clearErrors(form);
        if (submit) submit.disabled = true;

        try {
            const res = await fetch(form.action, {
                method: 'POST', // el _method del formulario (PUT al editar) lo interpreta Laravel.
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                body: new FormData(form),
            });

            const payload = await res.json().catch(() => ({}));

            if (res.status === 422) {
                paintErrors(form, payload.errors);
                form.querySelector('.is-invalid:not([type="hidden"])')?.focus();
                return;
            }

            if (!res.ok || payload.success === false) {
                swalError(payload.message);
                return;
            }

            form.dispatchEvent(new CustomEvent('crud:saved', { detail: payload.data }));

            if (window.Swal) {
                await window.Swal.fire({
                    title: 'Proceso exitoso',
                    text: payload.message || 'Guardado correctamente.',
                    icon: 'success',
                });
            }
            if (form.dataset.redirect) window.location.href = form.dataset.redirect;
        } catch (err) {
            swalError('No se pudo conectar con el servidor.');
        } finally {
            if (submit) submit.disabled = false;
        }
    }

    async function submitConfirmForm(form) {
        const formData = new FormData(form);
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                body: formData,
            });
            const payload = await res.json().catch(() => ({}));

            if (!res.ok || payload.success === false) {
                swalError(payload.message);
                return;
            }

            swalSuccess(payload.message);
            const table = form.closest('.crud-table-card')?.querySelector('table.dataTable')
                || document.querySelector('table.dataTable');
            if (table && window.jQuery) window.jQuery(table).DataTable().ajax.reload(null, false);
        } catch (err) {
            swalError('No se pudo conectar con el servidor.');
        }
    }

    ready(() => {
        document.querySelectorAll('[data-crud-modal]').forEach(initModal);
    });

    document.addEventListener('change', (e) => {
        if (e.target && e.target.classList && e.target.classList.contains('is-invalid')) {
            e.target.classList.remove('is-invalid');
            const feedback = e.target.closest('.mb-3, .mb-1, .col-12, .col-md-6')?.querySelector('.invalid-feedback[data-server-error]');
            if (feedback) {
                feedback.textContent = '';
                feedback.style.display = '';
            }
        }
    });

    // ---------------------------------------------------------------------
    // Listados: DataTable con datos AJAX o filas existentes + filtros reutilizables
    // ---------------------------------------------------------------------

    function initListing(opts) {
        if (!window.jQuery) return null;
        const $ = window.jQuery;

        const config = {
            processing: true,
            serverSide: false,
            order: opts.order || [[0, 'asc']],
            pageLength: opts.pageLength || 5,
            lengthMenu: opts.lengthMenu || [5, 10, 25, 50],
            autoWidth: false,
            layout: {
                topStart: null,
                topEnd: null,
                bottomStart: ['pageLength', 'info'],
                bottomEnd: 'paging',
            },
            language: Object.assign(
                {
                    emptyTable: 'No hay registros',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_',
                    infoEmpty: 'Mostrando 0 a 0 de 0',
                    infoFiltered: '(filtrado de _MAX_)',
                    lengthMenu: 'Mostrar _MENU_',
                    zeroRecords: 'No se encontraron registros',
                    paginate: { first: 'Primero', last: 'Último', next: 'Siguiente', previous: 'Anterior' },
                },
                opts.language || {}
            ),
        };
        if (opts.ajaxUrl) {
            config.ajax = { url: opts.ajaxUrl, dataSrc: 'data' };
            config.columns = opts.columns;
        }

        const table = $(opts.table).DataTable(config);

        if (opts.globalFilter) {
            $(opts.globalFilter).on('input', function () {
                table.search(this.value).draw();
            });
        }

        if (opts.statusFilter) {
            $(opts.statusFilter.input).on('change', function () {
                const v = this.value;
                table.column(opts.statusFilter.column).search(v ? '^' + v + '\\b' : '', true, false).draw();
            });
        }

        if (opts.extraFilters) {
            opts.extraFilters.forEach((f) => {
                $(f.input).on('change', function () {
                    table.column(f.column).search(this.value || '', false, false).draw();
                });
            });
        }

        if (opts.clearButton) {
            $(opts.clearButton).on('click', function () {
                if (opts.globalFilter) $(opts.globalFilter).val('');
                if (opts.statusFilter) $(opts.statusFilter.input).val('');
                if (opts.extraFilters) opts.extraFilters.forEach((f) => $(f.input).val(''));
                table.search('').columns().search('').draw();
            });
        }

        return table;
    }

    // status es tinyint (1 = activo, 0 = inactivo). Se acepta también 'active' / true para que los
    // módulos que aún usen texto (otras ramas) sigan funcionando con estas mismas funciones.
    function isActiveValue(value) {
        return value === 'active' || value === true || Number(value) === 1;
    }

    function escapeAttr(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function actionsCell(record, cfg) {
        const recordJson = escapeAttr(JSON.stringify(record));
        const statusValue = record[cfg.activeField || 'status'];
        const isActive = cfg.activeValue !== undefined ? statusValue === cfg.activeValue : isActiveValue(statusValue);
        const label = cfg.entityLabel ? cfg.entityLabel(record) : '';
        // Hooks opcionales por registro (ej. tipos protegidos): devolver false oculta el botón.
        // window.AdminCrudCan (layout crud) trae los permisos del usuario en este módulo.
        const can = window.AdminCrudCan || { edit: true, delete: true };
        const canEdit = can.edit !== false && (cfg.canEdit ? cfg.canEdit(record) : true);
        const canToggle = can.edit !== false && (cfg.canToggle ? cfg.canToggle(record) : true);
        const canDelete = can.delete !== false && cfg.deleteRoute && (cfg.canDelete ? cfg.canDelete(record) : true);
        const toggleTitle = isActive
            ? cfg.deactivateTitle || '¿Desactivar este registro?'
            : cfg.activateTitle || '¿Activar este registro?';
        const toggleText = isActive
            ? cfg.deactivateText || 'No aparecerá en nuevos registros, pero se conserva en el historial.'
            : cfg.activateText || 'Volverá a estar disponible para nuevos registros.';

        // Con viewUrl / editUrl (módulos de página completa, ej. Zonas) ver y editar son enlaces en vez de abrir el modal.
        const viewButton = cfg.viewUrl
            ? `<a href="${escapeAttr(cfg.viewUrl(record.id))}" class="crud-action crud-action-view"
                    title="Ver detalle" aria-label="Ver detalle de ${escapeAttr(label)}">
                    <i class="bi bi-eye"></i>
                </a>`
            : `<button type="button" class="crud-action crud-action-view" data-bs-toggle="modal"
                    data-bs-target="${cfg.modal}" data-crud-mode="view" data-record="${recordJson}"
                    title="Ver detalle" aria-label="Ver detalle de ${escapeAttr(label)}">
                    <i class="bi bi-eye"></i>
                </button>`;
        const editButton = cfg.editUrl
            ? `<a href="${escapeAttr(cfg.editUrl(record.id))}" class="crud-action crud-action-edit"
                    title="Editar" aria-label="Editar ${escapeAttr(label)}">
                    <i class="bi bi-pencil"></i>
                </a>`
            : `<button type="button" class="crud-action crud-action-edit" data-bs-toggle="modal"
                    data-bs-target="${cfg.modal}" data-crud-mode="edit" data-record="${recordJson}"
                    data-action="${escapeAttr(cfg.editRoute(record.id))}"
                    title="Editar" aria-label="Editar ${escapeAttr(label)}">
                    <i class="bi bi-pencil"></i>
                </button>`;

        return `
            <div class="crud-actions">
                ${cfg.extraActions || ''}
                ${viewButton}
                ${canEdit ? editButton : ''}
                ${canToggle ? `<form action="${escapeAttr(cfg.toggleRoute(record.id))}" method="POST" class="d-inline"
                    data-confirm data-confirm-title="${escapeAttr(toggleTitle)}"
                    data-confirm-text="${escapeAttr(toggleText)}"
                    data-confirm-button="${isActive ? 'Sí, desactivar' : 'Sí, activar'}">
                    <input type="hidden" name="_token" value="${escapeAttr(csrfToken())}">
                    <input type="hidden" name="_method" value="PATCH">
                    <button type="submit" class="crud-action ${isActive ? 'crud-action-toggle-on' : 'crud-action-toggle-off'}"
                        title="${isActive ? 'Desactivar' : 'Activar'}"
                        aria-label="${isActive ? 'Desactivar' : 'Activar'} ${escapeAttr(label)}">
                        <i class="bi ${isActive ? 'bi-toggle-on' : 'bi-toggle-off'}"></i>
                    </button>
                </form>` : ''}
                ${canDelete ? `
                <form action="${escapeAttr(cfg.deleteRoute(record.id))}" method="POST" class="d-inline"
                    data-confirm data-confirm-title="${escapeAttr(cfg.deleteTitle || '¿Eliminar este registro?')}"
                    data-confirm-text="${escapeAttr(cfg.deleteText || 'Se eliminará de forma permanente y no se podrá recuperar. Si solo quieres ocultarlo, usa desactivar.')}"
                    data-confirm-button="Sí, eliminar">
                    <input type="hidden" name="_token" value="${escapeAttr(csrfToken())}">
                    <input type="hidden" name="_method" value="DELETE">
                    <button type="submit" class="crud-action crud-action-delete" title="Eliminar"
                        aria-label="Eliminar ${escapeAttr(label)}">
                        <i class="bi bi-trash"></i>
                    </button>
                </form>` : ''}
            </div>`;
    }

    function statusBadge(record, labels, field) {
        field = field || 'status';
        const active = isActiveValue(record[field]);
        const text = (labels && labels[record[field]]) || (active ? 'Activo' : 'Inactivo');
        return `<span class="crud-status crud-status-${active ? 'active' : 'inactive'}">${text}</span>`;
    }

    // ---------------------------------------------------------------------
    // Ampliar las imágenes (miniaturas) de los listados
    // ---------------------------------------------------------------------

    function zoomImage(src, title, gallery) {
        if (!src) return;
        if (!window.Swal) {
            window.open(src, '_blank', 'noopener');
            return;
        }

        const urls = Array.isArray(gallery) && gallery.length > 1 ? gallery : [];
        const wrap = document.createElement('div');

        const main = document.createElement('img');
        main.src = src;
        main.alt = title || '';
        main.style.cssText = 'display:block;margin:0 auto;max-width:100%;max-height:68vh;object-fit:contain;border-radius:8px;';
        wrap.appendChild(main);

        if (urls.length) {
            let current = src;
            const strip = document.createElement('div');
            strip.style.cssText = 'display:flex;flex-wrap:wrap;justify-content:center;gap:8px;margin-top:14px;';

            const mark = () => strip.querySelectorAll('img').forEach((thumb) => {
                thumb.style.outline = thumb.dataset.url === current ? '3px solid #012549' : '3px solid transparent';
            });

            urls.forEach((url) => {
                const thumb = document.createElement('img');
                thumb.src = url;
                thumb.alt = '';
                thumb.dataset.url = url;
                thumb.style.cssText = 'width:64px;height:64px;object-fit:cover;border-radius:6px;cursor:pointer;outline-offset:1px;';
                thumb.addEventListener('click', () => {
                    current = url;
                    main.src = url;
                    mark();
                });
                strip.appendChild(thumb);
            });

            wrap.appendChild(strip);
            mark();
        }

        window.Swal.fire({
            titleText: title || '', // titleText (no title) para que un nombre con "<" no se interprete como HTML
            html: wrap,
            showConfirmButton: false,
            showCloseButton: true,
            width: '760px',
        });
    }

    document.addEventListener('click', (event) => {
        const img = event.target.closest('img.crud-logo-thumb');
        if (!img) return;

        let gallery = [];
        try {
            gallery = JSON.parse(img.dataset.zoomGallery || '[]');
        } catch (e) {
            gallery = [];
        }

        zoomImage(img.currentSrc || img.src, img.dataset.zoomTitle || img.alt, gallery);
    });

    const zoomStyle = document.createElement('style');
    zoomStyle.textContent = 'img.crud-logo-thumb{cursor:zoom-in}';
    document.head.appendChild(zoomStyle);

    window.AdminCrud = { initListing, actionsCell, statusBadge, zoomImage, escapeAttr, refreshTable(selector) {
        if (window.jQuery) window.jQuery(selector).DataTable().ajax.reload(null, false);
    } };
})();
