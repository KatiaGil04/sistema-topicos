{{-- Modal 3: Detalles del Cambio #ID (Avance 06 - 2.b.3, Pág. 4) --}}
<div class="modal fade" id="change-detail-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content crud-modal">
            <div class="modal-header d-flex justify-content-between align-items-center py-3">
                <div>
                    <h5 class="modal-title fw-bold mb-0">
                        <i class="bi bi-arrow-left-right me-2"></i>Detalles del Cambio #<span id="cd-id"></span>
                    </h5>
                    <small class="text-white-50"><i class="bi bi-calendar3 me-1"></i><span id="cd-date"></span></small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span id="cd-type-badge" class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-bold">Turno</span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <div class="modal-body p-4">
                {{-- Comparativa Lado a Lado: Valores Anteriores vs Valores Nuevos --}}
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="rounded border h-100 overflow-hidden" style="background: var(--crud-surface); border-color: var(--crud-border) !important;">
                            <div class="px-3 py-2 text-white d-flex align-items-center gap-2" style="background-color: #dc2626;">
                                <i class="bi bi-arrow-left-circle-fill fs-5"></i>
                                <div>
                                    <div class="fw-bold small">Valores Anteriores</div>
                                    <div style="font-size: 0.7rem; opacity: 0.9;">Estado previo al cambio</div>
                                </div>
                            </div>
                            <div id="cd-previous-list" class="p-3"></div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="rounded border h-100 overflow-hidden" style="background: var(--crud-surface); border-color: var(--crud-border) !important;">
                            <div class="px-3 py-2 text-white d-flex align-items-center gap-2" style="background-color: #16a34a;">
                                <i class="bi bi-arrow-right-circle-fill fs-5"></i>
                                <div>
                                    <div class="fw-bold small">Valores Nuevos</div>
                                    <div style="font-size: 0.7rem; opacity: 0.9;">Estado después del cambio</div>
                                </div>
                            </div>
                            <div id="cd-new-list" class="p-3"></div>
                        </div>
                    </div>
                </div>

                {{-- Información del Cambio --}}
                <div class="rounded border overflow-hidden mb-3" style="background: var(--crud-surface); border-color: var(--crud-border) !important;">
                    <div class="px-3 py-2 text-white d-flex align-items-center gap-2" style="background-color: #0284c7;">
                        <i class="bi bi-info-circle-fill"></i>
                        <div>
                            <div class="fw-bold small">Información del Cambio</div>
                            <div style="font-size: 0.7rem; opacity: 0.9;">Detalles adicionales del proceso</div>
                        </div>
                    </div>
                    <div class="p-3">
                        <div class="row g-3 text-center">
                            <div class="col-6 col-md-3">
                                <div class="p-2 rounded h-100" style="background: var(--crud-surface-muted);">
                                    <div class="d-inline-flex align-items-center justify-content-center rounded text-white mb-1" style="width: 34px; height: 34px; background-color: #0284c7;">
                                        <i class="bi bi-arrow-left-right"></i>
                                    </div>
                                    <div class="text-muted text-uppercase fw-bold" style="font-size: 0.65rem;">Tipo de Cambio</div>
                                    <div id="cd-info-type" class="fw-bold small mt-1" style="color: var(--crud-text-strong);">—</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-2 rounded h-100" style="background: var(--crud-surface-muted);">
                                    <div class="d-inline-flex align-items-center justify-content-center rounded text-white mb-1" style="width: 34px; height: 34px; background-color: #012549;">
                                        <i class="bi bi-person-check-fill"></i>
                                    </div>
                                    <div class="text-muted text-uppercase fw-bold" style="font-size: 0.65rem;">Realizado Por</div>
                                    <div id="cd-info-author" class="fw-bold small mt-1" style="color: var(--crud-text-strong);">—</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-2 rounded h-100" style="background: var(--crud-surface-muted);">
                                    <div class="d-inline-flex align-items-center justify-content-center rounded text-dark mb-1" style="width: 34px; height: 34px; background-color: #f59e0b;">
                                        <i class="bi bi-calendar-event-fill"></i>
                                    </div>
                                    <div class="text-muted text-uppercase fw-bold" style="font-size: 0.65rem;">Fechas (Antes → Después)</div>
                                    <div id="cd-info-date" class="fw-bold small mt-1" style="color: var(--crud-text-strong);">—</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-2 rounded h-100" style="background: var(--crud-surface-muted);">
                                    <div class="d-inline-flex align-items-center justify-content-center rounded text-white mb-1" style="width: 34px; height: 34px; background-color: #16a34a;">
                                        <i class="bi bi-list-task"></i>
                                    </div>
                                    <div class="text-muted text-uppercase fw-bold" style="font-size: 0.65rem;">Programación</div>
                                    <div class="fw-bold small mt-1">
                                        <a id="cd-info-op-link" href="#" class="text-decoration-none fw-bold">#—</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Motivo del Cambio --}}
                <div class="rounded border overflow-hidden" style="background: var(--crud-surface); border-color: var(--crud-border) !important;">
                    <div class="px-3 py-2 fw-bold small" style="background: var(--crud-surface-muted); color: var(--crud-text-strong);">
                        <i class="bi bi-chat-left-quote-fill text-info me-1"></i> Motivo del Cambio
                    </div>
                    <div class="p-3 small">
                        <div id="cd-reason-title" class="fw-bold mb-1" style="color: var(--crud-text-strong);"></div>
                        <div id="cd-reason-desc" class="text-muted"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('js')
    <script>
        window._AdminLTE_Ready(() => {
            function renderValueList(items, colorHex) {
                if (!Array.isArray(items) || items.length === 0) {
                    return '<div class="text-muted small">Sin datos</div>';
                }
                return items.map(item => `
                    <div class="d-flex align-items-center gap-3 p-2 mb-2 rounded" style="background: var(--crud-surface-muted);">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle"
                             style="width: 30px; height: 30px; background: ${colorHex}20; color: ${colorHex}; flex-shrink: 0;">
                            <i class="bi ${item.icon || 'bi-dot'}"></i>
                        </div>
                        <div>
                            <div class="text-muted fw-bold text-uppercase" style="font-size: 0.65rem;">${item.label}</div>
                            <div class="fw-bold small" style="color: ${colorHex};">${item.value}</div>
                        </div>
                    </div>
                `).join('');
            }

            document.addEventListener('click', (e) => {
                const btn = e.target.closest('.js-view-change-detail');
                if (!btn) return;

                const url = btn.dataset.url;
                if (!url) return;

                fetch(url, { headers: { 'Accept': 'application/json' } })
                    .then(res => res.json())
                    .then(data => {
                        document.getElementById('cd-id').textContent = data.id;
                        document.getElementById('cd-date').textContent = data.substituted_at;
                        document.getElementById('cd-type-badge').textContent = data.type_label;
                        document.getElementById('cd-info-type').textContent = data.type_label;
                        document.getElementById('cd-info-author').textContent = data.authorized_by;
                        document.getElementById('cd-info-date').innerHTML = data.previous_date && data.new_date
                            ? `<span class="text-danger">${data.previous_date}</span> <i class="bi bi-arrow-right mx-1"></i> <span class="text-success">${data.new_date}</span><div class="text-muted" style="font-size:0.65rem;">Reg.: ${data.substituted_at}</div>`
                            : data.substituted_at;

                        const opLink = document.getElementById('cd-info-op-link');
                        opLink.textContent = `#${data.operation_id} (${data.operation_code})`;
                        opLink.href = data.operation_url || '#';

                        document.getElementById('cd-reason-title').textContent = data.reason || 'Motivo registrado';
                        document.getElementById('cd-reason-desc').textContent = data.description || '';

                        document.getElementById('cd-previous-list').innerHTML = renderValueList(data.previous_values, '#dc2626');
                        document.getElementById('cd-new-list').innerHTML = renderValueList(data.new_values, '#16a34a');

                        const modal = new bootstrap.Modal(document.getElementById('change-detail-modal'));
                        modal.show();
                    })
                    .catch(err => console.error('Error cargando detalle del cambio:', err));
            });
        });
    </script>
@endpush

