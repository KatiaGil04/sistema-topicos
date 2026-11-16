@extends('adminlte::page')

@section('plugins.Sweetalert2', true)
@section('plugins.Select2', true)

@section('css')
    <link rel="stylesheet" href="{{ asset('css/admin/crud-base.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/crud-filters.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/crud-table.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/crud-table-colors.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/crud-brands.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/crud-vehicles.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/crud-zones.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/crud-users.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/crud-actions.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/crud-modal.css') }}">
@stop

@section('content')
    @yield('crud-content')
@stop

@push('js')
    {{-- Permisos del usuario en el módulo de esta página (Avance 07): crud.js oculta con esto
         los botones de editar, activar/desactivar y eliminar de los listados. --}}
    <script>
        window.AdminCrudCan = @json(\App\Support\PermissionRegistry::currentRouteAbilities());
    </script>
    <script src="{{ asset('js/admin/crud.js') }}"></script>

    @if (session('success'))
        <script>
            window._AdminLTE_Ready(() => {
                Swal.fire({ title: 'Proceso exitoso', text: @json(session('success')), icon: 'success' });
            });
        </script>
    @endif

    @if (session('error'))
        <script>
            window._AdminLTE_Ready(() => {
                Swal.fire({ title: 'Ocurrió un error', text: @json(session('error')), icon: 'error' });
            });
        </script>
    @endif

    @if ($errors->any())
        <script>
            window._AdminLTE_Ready(() => {
                Swal.fire({
                    title: 'Revisa los datos',
                    html: @json(implode('<br>', array_map('e', $errors->all()))),
                    icon: 'warning',
                    confirmButtonText: 'Entendido',
                });
            });
        </script>
    @endif
@endpush
