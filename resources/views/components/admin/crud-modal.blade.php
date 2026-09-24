@props([
    'id',
    'title' => 'Registrar',
    'description' => null,
    'icon' => 'bi bi-tag',
    'formAction' => '#',
    'formId',
    'titleId',
    'methodId',
    'submitId',
    'detailsId',
])

<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $titleId }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content crud-modal">
            <div class="modal-header">
                <div class="crud-modal-heading">
                    <span class="crud-modal-icon" aria-hidden="true">
                        <i class="{{ $icon }}"></i>
                    </span>
                    <div>
                        <h2 class="modal-title" id="{{ $titleId }}">{{ $title }}</h2>
                        @if ($description)
                            <p class="crud-modal-description">{{ $description }}</p>
                        @endif
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form id="{{ $formId }}" action="{{ $formAction }}" method="POST">
                @csrf
                <input type="hidden" name="_method" id="{{ $methodId }}" value="">
                <div class="modal-body">
                    {{ $slot }}
                    <dl id="{{ $detailsId }}" class="row mb-0 crud-modal-details" hidden>
                        {{ $details ?? '' }}
                    </dl>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" id="{{ $submitId }}" class="btn btn-primary">
                        <i class="bi bi-check-lg" aria-hidden="true"></i> Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
