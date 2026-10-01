@inject('layoutHelper', 'JeroenNoten\LaravelAdminLte\Helpers\LayoutHelper')
@inject('sidebarItemHelper', 'JeroenNoten\LaravelAdminLte\Helpers\SidebarItemHelper')

@php
    $sidebarMenuId = 'adminlte-sidebar-menu';
    $sidebarMenu = $adminlte->menu('sidebar');
    $sidebarSearchItems = array_filter($sidebarMenu, function ($item) use ($sidebarItemHelper) {
        return $sidebarItemHelper->isSearch($item);
    });
    $sidebarMenuItems = array_filter($sidebarMenu, function ($item) use ($sidebarItemHelper) {
        return ! $sidebarItemHelper->isSearch($item);
    });
@endphp

<link rel="stylesheet" href="{{ asset('css/admin/crud-base.css') }}">
<link rel="stylesheet" href="{{ asset('css/admin/sidebar.css') }}">

<aside class="{{ $layoutHelper->makeSidebarWrapperClasses() }}" 
    {{-- {!! $layoutHelper->makeSidebarData() !!} --}}
    >
    @include('adminlte::partials.common.brand-logo-xs')

    @foreach($sidebarSearchItems as $item)
        @include('adminlte::partials.sidebar.menu-item')
    @endforeach

    <div class="sidebar-wrapper">
        <nav id="navigation"
            aria-label="{{ config('adminlte.sidebar_nav_aria_label') ?: __('adminlte::adminlte.main_navigation') }}"
            class="mt-2">
            <ul class="{{ $layoutHelper->makeSidebarNavClasses() }}"
                id="{{ $sidebarMenuId }}"
                data-lte-toggle="treeview"
                {!! $layoutHelper->makeSidebarNavData() !!}>
                @each('adminlte::partials.sidebar.menu-item', $sidebarMenuItems, 'item')
            </ul>
        </nav>
    </div>

    <div id="sidebar-mascot" class="text-center px-3">
        <img src="{{ asset('imagenes/persona_basura.png') }}"
             alt="Personal de Chiclayo Limpia"
             style="width: 190px; max-width: 100%; height: auto;">
    </div>
</aside>
