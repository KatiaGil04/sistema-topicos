@props([
    'id',
    'title' => 'Registrar',
    'description' => null,
    'icon' => 'bi bi-tag',
    'formAction' => '#',
    'formId' => null,
    'titleId' => null,
    'methodId' => null,
    'submitId' => null,
    'detailsId' => null,
    // Modo genérico: lo controla public/js/admin/crud.js (ver, crear y editar sin JS propio).
    'crud' => false,
    'editTitle' => null,
    'detailTitle' => null,
    'submitText' => 'Guardar',
    'editSubmitText' => null,
])

@php
    $formId ??= $id . '-form';
    $titleId ??= $id . '-title';
    $methodId ??= $id . '-method';
    $submitId ??= $id . '-submit';
    $detailsId ??= $id . '-details';
@endphp

<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $titleId }}" aria-hidden="true"
    @if ($crud)
        data-crud-modal
        data-store-action="{{ $formAction }}"
        data-create-title="{{ $title }}"
        data-edit-title="{{ $editTitle ?? $title }}"
        data-detail-title="{{ $detailTitle ?? $title }}"
        data-submit-create="{{ $submitText }}"
        data-submit-edit="{{ $editSubmitText ?? $submitText }}"
    @endif
    {{ $attributes }}>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable crud-modal-dialog">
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
            <form id="{{ $formId }}" action="{{ $formAction }}" method="POST" novalidate>
                @csrf
                <input type="hidden" name="_method" id="{{ $methodId }}" value="" @if ($crud) disabled @endif>
                @if ($crud)
                    <input type="hidden" name="_mode" value="create">
                    <input type="hidden" name="_form_action" value="{{ $formAction }}">
                @endif
                <div class="modal-body">
                    {{ $slot }}
                    <dl id="{{ $detailsId }}" class="row mb-0 crud-modal-details" hidden>
                        {{ $details ?? '' }}
                    </dl>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" id="{{ $submitId }}" class="btn btn-primary">
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        <span class="js-submit-label">{{ $submitText }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
