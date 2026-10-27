@if (Gate::allows('viewAny', \Axn\UsersAccess\Contracts\User::class) || Gate::allows('viewAny', \Axn\UsersAccess\Contracts\Role::class))
    <a class="nav-link {!! Route::is(users_access_route_name('access.*')) ? 'active' : 'collapsed' !!}" href="#" data-bs-toggle="collapse" data-bs-target="#collapse-access" aria-expanded="false" aria-controls="collapse-access">
        <div class="sb-nav-link-icon"><i class="fa-light fa-users"></i></div>
        <span class="sb-nav-link-label">{!! trans('navigation.access') !!}</span>
        <div class="sb-sidenav-collapse-arrow"><i class="fa-light fa-caret-down fa-lg"></i></div>
    </a>
    <div class="collapse {!! Route::is(users_access_route_name('access.*')) ? 'show' : '' !!}" id="collapse-access" data-bs-parent="#sidenavAccordion">
        <nav class="sb-sidenav-menu-nested nav">
            @can ('viewAny', \Axn\UsersAccess\Contracts\User::class)
                <a href="{{ route(users_access_route_name('access.users.list')) }}"
                    class="nav-link {!! Route::is(users_access_route_name('access.users.*')) ? 'active' : '' !!}">
                    {!! trans('navigation.users') !!}
                </a>
            @endcan
            @can ('viewAny', \Axn\UsersAccess\Contracts\Role::class)
                <a href="{{ route(users_access_route_name('access.roles.list')) }}"
                    class="nav-link {!! Route::is(users_access_route_name('access.roles.*')) ? 'active' : '' !!}">
                    {!! trans('navigation.roles') !!}
                </a>
            @endcan
            @superadmin
                <a href="{{ route(users_access_route_name('access.permissions.list')) }}"
                    class="nav-link {!! Route::is(users_access_route_name('access.permissions.*')) ? 'active' : '' !!}">
                    {!! trans('users-access::permissions.title') !!}
                </a>
                <a href="{{ route(users_access_route_name('access.settings.edit')) }}"
                    class="nav-link {!! Route::is(users_access_route_name('access.settings.*')) ? 'active' : '' !!}">
                    {!! trans('users-access::settings.settings') !!}
                </a>
            @endsuperadmin
        </nav>
    </div>
@endif
