@can('manage clients')
    <a class="nav-link {!! Route::is('admin.exports.*') ? 'active' : '' !!}" href="{{ route('admin.exports.index') }}">
        <div class="sb-nav-link-icon"><i class="fa-light fa-file-excel"></i></div>
        <span class="sb-nav-link-label">Exports</span>
    </a>
@endcan
