/**
 * Comportamiento compartido de los CRUD con modal del panel admin.
 *
 * Modal genérico (<x-admin.crud-modal crud ...>):
 *   - Botones que lo abren: data-bs-toggle="modal" data-bs-target="#id"
 *       data-crud-mode="view|edit"   (sin este atributo se abre en modo crear)
 *       data-record='{"campo":"valor"}'  valores que rellenan los campos por su atributo name
 *       data-action="/ruta/update"   solo en modo editar
 *   - Los campos con name que empieza por "_" (_token, _method...) se ignoran.
 *   - Elementos con data-detail="campo" se rellenan en modo ver.
 *
 * Confirmación: <form data-confirm data-confirm-title data-confirm-text data-confirm-button>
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

    function dataFields(form) {
        return Array.from(form.elements).filter((el) =>
            el.name && !el.name.startsWith('_') && el.type !== 'submit' && el.type !== 'button'
        );
    }

    function configure(modal, { mode, record = {}, action, keepErrors = false }) {
        const form = modal.querySelector('form');
        const d = modal.dataset;
        const isView = mode === 'view';
        const isEdit = mode === 'edit';

        form.reset();

        if (!keepErrors) {
            form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        }

        dataFields(form).forEach((el) => {
            if (Object.prototype.hasOwnProperty.call(record, el.name)) {
                el.value = record[el.name] ?? '';
            }
            el.disabled = isView;
        });

        form.action = action || d.storeAction;

        // Un input _method vacío rompe la petición; en crear se deshabilita para que no se envíe.
        const method = form.querySelector('input[name="_method"]');
        if (method) {
            method.value = 'PUT';
            method.disabled = !isEdit;
        }

        const modeInput = form.querySelector('input[name="_mode"]');
        if (modeInput) modeInput.value = isView ? 'create' : mode;
        const actionInput = form.querySelector('input[name="_form_action"]');
        if (actionInput) actionInput.value = form.action;

        const title = modal.querySelector('.modal-title');
        if (title) {
            title.textContent = isView ? d.detailTitle : isEdit ? d.editTitle : d.createTitle;
        }

        const submit = form.querySelector('button[type="submit"]');
        if (submit) {
            submit.hidden = isView;
            const label = submit.querySelector('.js-submit-label');
            if (label) label.textContent = isEdit ? d.submitEdit : d.submitCreate;
        }

        const details = modal.querySelector('.crud-modal-details');
        if (details) {
            details.hidden = !isView;
            details.querySelectorAll('[data-detail]').forEach((el) => {
                el.textContent = record[el.dataset.detail] || '-';
            });
        }
    }

    function initModal(modal) {
        modal.addEventListener('show.bs.modal', (event) => {
            if (modal._pendingContext) {
                configure(modal, modal._pendingContext);
                modal._pendingContext = null;
                return;
            }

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
            const first = modal.querySelector(
                'input:not([type="hidden"]):not(:disabled), textarea:not(:disabled), select:not(:disabled)'
            );
            if (first) first.focus();
        });

        // Reabrir el modal con lo escrito cuando el servidor devolvió errores de validación.
        if (modal.dataset.reopen && window.bootstrap) {
            try {
                const r = JSON.parse(modal.dataset.reopen);
                modal._pendingContext = {
                    mode: r.mode === 'edit' ? 'edit' : 'create',
                    record: r.values || {},
                    action: r.action,
                    keepErrors: true,
                };
                window.bootstrap.Modal.getOrCreateInstance(modal).show();
            } catch (e) {
                modal._pendingContext = null;
            }
        }
    }

    ready(() => {
        document.querySelectorAll('[data-crud-modal]').forEach(initModal);
    });

    // Confirmación con SweetAlert2 para formularios marcados con data-confirm.
    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-confirm]');
        if (!form || typeof window.Swal === 'undefined') return;

        event.preventDefault();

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
            if (result.isConfirmed) form.submit();
        });
    });
})();
