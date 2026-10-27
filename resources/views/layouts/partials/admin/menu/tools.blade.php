@if (Gate::allows('view technical informations') || Gate::allows('view logs') || Route::has('admin.tools.crud-generator.show-form') || (Route::has('truss.index') && is_super_admin()))
    <a class="nav-link {!! Route::is('admin.tools.*') ? 'active' : 'collapsed' !!}" href="#" data-bs-toggle="collapse" data-bs-target="#collapse-tools" aria-expanded="false" aria-controls="collapse-tools">
        <div class="sb-nav-link-icon"><i class="fa-light fa-tools"></i></div>
        <span class="sb-nav-link-label">{!! trans('navigation.tools') !!}</span>
        <div class="sb-sidenav-collapse-arrow"><i class="fa-light fa-caret-down fa-lg"></i></div>
    </a>
    <div class="collapse {!! Route::is('admin.tools.*') ? 'show' : '' !!}" id="collapse-tools" data-bs-parent="#sidenavAccordion">
        <nav class="sb-sidenav-menu-nested nav">
            @can('view technical informations')
                <a href="{!! route(app_informations_route_name('tools.technical-informations.general')) !!}"
                    class="nav-link {!! Route::is(app_informations_route_name('tools.technical-informations.*')) ? ' active' : '' !!}">
                        Informations
                </a>
            @endcan
            @can('view logs')
                <a href="{!! route(app_informations_route_name('tools.logs.index')) !!}"
                    class="nav-link {!! Route::is(app_informations_route_name('tools.logs.*')) ? ' active' : '' !!}">
                        Fichiers logs
                </a>
            @endcan
            @if (Route::has('admin.tools.crud-generator.step.theme'))
                <a href="{!! route('admin.tools.crud-generator.step.theme') !!}"
                    class="nav-link {!! Route::is('admin.tools.crud-generator.*') ? ' active' : '' !!}">
                        Générateur CRUD
                </a>
            @endif
            @if (Route::has('truss.index') && is_super_admin())
                <a href="{!! route('truss.index') !!}"
                    class="nav-link"
                    target="_blank"
                    rel="noopener">
                        Schéma de la base
                </a>
            @endif
        </nav>
    </div>
@endif
