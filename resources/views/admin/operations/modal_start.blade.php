<div class="modal fade" id="modal-start-operation" tabindex="-1" aria-labelledby="modal-start-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content crud-modal">
            <div class="modal-header">
                <div class="crud-modal-heading">
                    <span class="crud-modal-icon" aria-hidden="true" style="background: #e8f1f8; color: #012549;">
                        <i class="bi bi-play-circle-fill"></i>
                    </span>
                    <div>
                        <h2 class="modal-title" id="modal-start-title">Iniciar Recorrido</h2>
                        <p class="crud-modal-description" id="modal-start-subtitle">Validación previa y despacho a campo</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            {{-- Bloque cuando SI puede iniciar --}}
            <form id="form-start-operation" action="" method="POST">
                @csrf
                <div class="modal-body">
                    <div id="start-allowed-block">
                        <div class="alert alert-info border-0 mb-3" style="background-color: #e8f1f8; color: #012549;">
                            <i class="bi bi-info-circle-fill me-1"></i>
                            Todos los requisitos de validación han sido verificados satisfactoriamente:
                            <ul class="mb-0 mt-2 small">
                                <li>Programación vigente y activa.</li>
                                <li>Vehículo disponible y operativo.</li>
                                <li>Tripulación completa con asistencia confirmada.</li>
                            </ul>
                        </div>
                        <p class="mb-2">¿Está seguro de autorizar la salida y pasar la operación a estado <strong>EN RECORRIDO</strong>?</p>
                        <small class="text-muted">Se registrará la hora actual como inicio real y se habilitará el monitoreo satelital en tiempo real.</small>
                    </div>

                    {{-- Bloque cuando NO puede iniciar (muestra motivos según SCRUM) --}}
                    <div id="start-blocked-block" hidden>
                        <div class="alert alert-warning border-0 mb-2">
                            <h6 class="fw-bold mb-2 text-dark"><i class="bi bi-exclamation-octagon-fill text-danger me-1"></i> No es posible iniciar el recorrido</h6>
                            <p class="small mb-2">Se detectaron los siguientes impedimentos obligatorios:</p>
                            <ul id="start-reasons-list" class="small mb-0 text-danger ps-3"></ul>
                        </div>
                        <p class="small text-muted mb-0">Corrija las asistencias o realice una sustitución de recursos antes de iniciar.</p>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" id="btn-confirm-start" class="btn btn-success">
                        <i class="bi bi-play-fill"></i> Iniciar Ahora
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('js')
    <script>
        window._AdminLTE_Ready(() => {
            const startModal = document.getElementById('modal-start-operation');
            const startForm = document.getElementById('form-start-operation');
            const allowedBlock = document.getElementById('start-allowed-block');
            const blockedBlock = document.getElementById('start-blocked-block');
            const reasonsList = document.getElementById('start-reasons-list');
            const confirmBtn = document.getElementById('btn-confirm-start');
            const subtitle = document.getElementById('modal-start-subtitle');

            if (startModal) {
                startModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    if (!button) return;

                    const code = button.dataset.code || '';
                    const canStart = button.dataset.canStart === '1';
                    const action = button.dataset.action || '';
                    const reasons = JSON.parse(button.dataset.reasons || '[]');

                    subtitle.textContent = `Operación ${code}`;
                    startForm.action = action;

                    if (canStart) {
                        allowedBlock.hidden = false;
                        blockedBlock.hidden = true;
                        confirmBtn.hidden = false;
                    } else {
                        allowedBlock.hidden = true;
                        blockedBlock.hidden = false;
                        confirmBtn.hidden = true;

                        reasonsList.innerHTML = '';
                        reasons.forEach(r => {
                            const li = document.createElement('li');
                            li.textContent = r;
                            reasonsList.appendChild(li);
                        });
                    }
                });
            }
        });
    </script>
@endpush
