@once
    @push('css')
        <style>
            .maintenance-breadcrumb { font-size: .875rem; margin-bottom: .75rem; }
            .maintenance-breadcrumb .breadcrumb { margin: 0; }
            .maintenance-link { white-space: nowrap; }
            .maintenance-status { font-weight: 600; }
            .maintenance-thumb { width: 56px; height: 40px; object-fit: cover; border-radius: 6px; }
        </style>
    @endpush
@endonce

<nav aria-label="Ruta de navegación" class="maintenance-breadcrumb">
    <ol class="breadcrumb">
        @foreach ($items as $label => $url)
            @if ($url)
                <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
            @else
                <li class="breadcrumb-item active" aria-current="page">{{ $label }}</li>
            @endif
        @endforeach
    </ol>
</nav>
