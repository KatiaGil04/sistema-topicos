@inject('layoutHelper', 'JeroenNoten\LaravelAdminLte\Helpers\LayoutHelper')

@php
    $dashboard_url = View::getSection('dashboard_url') ?? config('adminlte.dashboard_url', 'home');
    $dashboard_url = $layoutHelper->makeUrl($dashboard_url);
    $logoImg = asset(config('adminlte.logo_img', 'vendor/adminlte/dist/assets/img/AdminLTELogo.png'));
    $logoImgAlt = config('adminlte.logo_img_alt', 'Admin Logo');
    $brandClass = config('adminlte.classes_brand', '');
@endphp

<style>
    /* Estado por defecto: menú expandido - LOGO GRANDE */
    .sidebar-brand {
        padding: 1rem 0.5rem !important;
        min-height: 190px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        border: none !important;
        border-bottom: none !important;
        transition: all 0.3s ease-in-out !important;
    }

    .sidebar-brand .brand-link {
        padding: 0 !important;
        width: 100% !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        min-height: 170px !important;
        border: none !important;
        transition: all 0.3s ease-in-out !important;
    }

    .sidebar-brand .brand-link img {
        max-height: none !important;
        height: auto !important;
        width: 220px !important;
        max-width: 100% !important;
        object-fit: contain !important;
        transition: all 0.3s ease-in-out !important;
    }

    /* Estado colapsado: menú pequeño - LOGO PEQUEÑO */
    body.sidebar-mini .sidebar-brand {
        min-height: 70 !important;
        padding: 0.5rem !important;
    }

    body.sidebar-mini .sidebar-brand .brand-link {
        min-height: auto !important;
    }

   
</style>

@if($layoutHelper->isLayoutTopnavEnabled())
    <a href="{{ $dashboard_url }}" class="navbar-brand d-flex align-items-center {{ $brandClass }}">
        <img src="{{ $logoImg }}" alt="{{ $logoImgAlt }}" style="width: 100%; max-width: 100%; height: auto; object-fit: contain; padding: 5px 0;">
    </a>
@else
    <div class="sidebar-brand">
        <a href="{{ $dashboard_url }}" class="brand-link {{ $brandClass }}">
            <img src="{{ $logoImg }}" alt="{{ $logoImgAlt }}">
        </a>
    </div>
@endif
