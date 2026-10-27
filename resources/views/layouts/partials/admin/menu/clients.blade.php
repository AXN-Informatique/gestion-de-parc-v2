@can('manage clients')
    <a class="nav-link {!! Route::is('admin.clients.*') ? 'active' : '' !!}" href="{!! route('admin.clients.list') !!}">
        <div class="sb-nav-link-icon"><i class="fa-light fa-building"></i></div>
        <span class="sb-nav-link-label">Clients</span>
    </a>
@endcan
