@can('manage clients')
    <a class="nav-link {!! Route::is('admin.clients.*') && ! Route::is('admin.clients.toutes-demandes-interventions.*') && ! Route::is('admin.clients.tous-contrats-maintenance.*') ? 'active' : '' !!}" href="{{ route('admin.clients.list') }}">
        <div class="sb-nav-link-icon"><i class="fa-light fa-building"></i></div>
        <span class="sb-nav-link-label">Clients</span>
    </a>
    <a class="nav-link {!! Route::is('admin.clients.toutes-demandes-interventions.*') ? 'active' : '' !!}" href="{{ route('admin.clients.toutes-demandes-interventions.list') }}">
        <div class="sb-nav-link-icon"><i class="fa-light fa-screwdriver-wrench"></i></div>
        <span class="sb-nav-link-label">Demandes d’intervention</span>
    </a>
    <a class="nav-link {!! Route::is('admin.clients.tous-contrats-maintenance.*') ? 'active' : '' !!}" href="{{ route('admin.clients.tous-contrats-maintenance.list') }}">
        <div class="sb-nav-link-icon"><i class="fa-light fa-file-contract"></i></div>
        <span class="sb-nav-link-label">Contrats de maintenance</span>
    </a>
@endcan
