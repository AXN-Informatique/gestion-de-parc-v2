
{{--
<div class="sb-sidenav-menu-heading">
    Exemple titre menu
</div> --}}


<a class="nav-link {!! Route::is('admin.dashboard') ? 'active' : '' !!}" href="{{ route('admin.dashboard') }}">
    <div class="sb-nav-link-icon"><i class="fa-light fa-tachometer-alt"></i></div>
    <span class="sb-nav-link-label">{!! trans('navigation.dashboard') !!}</span>
</a>

{{-- <div class="sb-sidenav-menu-heading">
    Exemple titre menu
</div> --}}

@include('layouts.partials.admin.menu.clients')

@include('layouts.partials.admin.menu.exports')

@include('layouts.partials.admin.menu.parameters')

@include('layouts.partials.admin.menu.access')

@include('layouts.partials.admin.menu.tools')

@include('layouts.partials.admin.menu.kitchen')
