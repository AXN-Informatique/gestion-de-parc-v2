@if (\Axn\ToolKit\Enums\AppEnv::isLocal(app_env_name()))
    <a class="nav-link {!! Route::is('sb-admin.tests.index') ? 'active' : 'collapsed' !!}" href="#" data-bs-toggle="collapse" data-bs-target="#collapse-kitchen" aria-expanded="false" aria-controls="collapse-kitchen">
        <div class="sb-nav-link-icon"><i class="fa-light fa-flask"></i></div>
        <span class="sb-nav-link-label">Kitchen</span>
        <div class="sb-sidenav-collapse-arrow"><i class="fa-light fa-caret-down fa-lg"></i></div>
    </a>
    <div class="collapse {!! Route::is('sb-admin.tests.index') ? 'show' : '' !!}" id="collapse-kitchen" data-bs-parent="#sidenavAccordion">
        <nav class="sb-sidenav-menu-nested nav">
            @if (Route::has('sb-admin.tests.index'))
                <a href="{!! route('sb-admin.tests.index') !!}" class="nav-link" target="_blank">
                    SB Admin <span class="ms-2"><i class="fa-light fa-external-link"></i></span>
                </a>
            @endif
            @if (Route::has('blade-ui-kit-bs.tests.index'))
                <a href="{!! route('blade-ui-kit-bs.tests.index') !!}" class="nav-link" target="_blank">
                    Blade UI Kit <span class="ms-2"><i class="fa-light fa-external-link"></i></span>
                </a>
            @endif
        </nav>
    </div>
@endif
