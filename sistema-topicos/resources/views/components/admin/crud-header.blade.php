@props([
    'title',
    'description',
    'buttonText' => 'Registrar',
    'buttonRoute' => '#',
    'buttonTarget' => null,
    'buttonIcon' => 'bi bi-plus-lg',
    'showButton' => true,
])

@once
    @push('css')
        <link rel="stylesheet" href="{{ asset('css/components/admin/crud-header.css') }}">
    @endpush
@endonce

<header {{ $attributes->merge(['class' => 'crud-header']) }}>
    <div>
        <h1 class="crud-header__title">{{ $title }}</h1>
        <p class="crud-header__description">{{ $description }}</p>
    </div>

    <div class="crud-header__actions">
        {{ $actions ?? '' }}
        {{-- El botón principal crea registros: se oculta si el usuario no tiene el permiso "crear" del módulo. --}}
        @if ($showButton && \App\Support\PermissionRegistry::currentRouteAbilities()['create'])
            <a href="{{ $buttonTarget ? '#' : $buttonRoute }}"
                @if ($buttonTarget) data-bs-toggle="modal" data-bs-target="{{ $buttonTarget }}" @endif
                class="crud-header__button">
                <i class="{{ $buttonIcon }}" aria-hidden="true"></i>
                <span>{{ $buttonText }}</span>
            </a>
        @endif
    </div>
</header>
