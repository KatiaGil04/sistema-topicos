@props([
    'title',
    'description',
    'buttonText' => 'Registrar',
    'buttonRoute' => '#',
    'buttonTarget' => null,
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

    <a href="{{ $buttonTarget ? '#' : $buttonRoute }}"
        @if ($buttonTarget) data-bs-toggle="modal" data-bs-target="{{ $buttonTarget }}" @endif
        class="crud-header__button">
        <i class="bi bi-plus-lg" aria-hidden="true"></i>
        <span>{{ $buttonText }}</span>
    </a>
</header>
