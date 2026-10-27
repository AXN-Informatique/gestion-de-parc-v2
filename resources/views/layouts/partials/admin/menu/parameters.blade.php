@canany([
    'manage parameters',
    'manage app-settings coordonnees',
    'manage app-settings contacts',
    'manage app-settings informations-societe',
    'manage app-settings administration-interface',
    'manage app-settings gestion-parc',
])
    <a class="nav-link {!! Route::is('admin.parameters.*') ? 'active' : 'collapsed' !!}" href="#" data-bs-toggle="collapse" data-bs-target="#collapse-parameters" aria-expanded="false" aria-controls="collapse-parameters">
        <div class="sb-nav-link-icon"><i class="fa-light fa-cog"></i></div>
        <span class="sb-nav-link-label">{!! trans('navigation.parameters') !!}</span>
        <div class="sb-sidenav-collapse-arrow"><i class="fa-light fa-caret-down fa-lg"></i></div>
    </a>
    <div class="collapse {!! Route::is('admin.parameters.*') ? 'show' : '' !!}" id="collapse-parameters" data-bs-parent="#sidenavAccordion">
        <nav class="sb-sidenav-menu-nested nav">
            @if (is_super_admin() && config('multilingual.enabled'))
                <a href="{!! route('admin.parameters.languages.list') !!}"
                    class="nav-link {!! Route::is('admin.parameters.languages.*') ? ' active' : '' !!}">
                        {!! trans('multilingual::languages-parameter.navigation') !!}
                </a>
            @endif
            @can ('manage parameters')
                {{-- Référentiel « gestion de parc » --}}
                <a href="{!! route('admin.parameters.referentiel.listes.list') !!}"
                    class="nav-link {!! Route::is('admin.parameters.referentiel.listes.*') ? 'active' : '' !!}">
                        Listes
                </a>
                <a href="{!! route('admin.parameters.referentiel.processeurs.list') !!}"
                    class="nav-link {!! Route::is('admin.parameters.referentiel.processeurs.*') ? 'active' : '' !!}">
                        Processeurs
                </a>
                <a href="{!! route('admin.parameters.referentiel.logiciels.list') !!}"
                    class="nav-link {!! Route::is('admin.parameters.referentiel.logiciels.*') ? 'active' : '' !!}">
                        Logiciels
                </a>
                <a href="{!! route('admin.parameters.referentiel.modeles-postes.list') !!}"
                    class="nav-link {!! Route::is('admin.parameters.referentiel.modeles-postes.*') ? 'active' : '' !!}">
                        Modèles de postes
                </a>
                <a href="{!! route('admin.parameters.referentiel.types-postes-avec-ecran.list') !!}"
                    class="nav-link {!! Route::is('admin.parameters.referentiel.types-postes-avec-ecran.*') ? 'active' : '' !!}">
                        Types de postes avec écran
                </a>
            @endcan
            @canany(['manage app-settings coordonnees', 'manage app-settings contacts', 'manage app-settings informations-societe', 'manage app-settings administration-interface', 'manage app-settings gestion-parc'])
                <a href="{!! route('admin.parameters.app-settings.index') !!}"
                    class="nav-link {!! Route::is('admin.parameters.app-settings.*') ? 'active' : '' !!}">
                        {!! trans('navigation.app-settings') !!}
                </a>
            @endcanany
        </nav>
    </div>
@endcanany