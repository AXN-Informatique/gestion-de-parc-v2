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
            @can ('manage parameters')
                {{-- Référentiel « gestion de parc » : écrans dédiés et paramètres
                     simples, regroupés par rubrique. --}}
                @php($ecransDedies = [
                    'Matériel' => [
                        'processeurs' => 'Processeurs',
                        'modeles-postes' => 'Modèles de postes',
                        'types-postes-avec-ecran' => 'Types de postes avec écran',
                    ],
                    'Logiciels' => [
                        'logiciels' => 'Logiciels',
                    ],
                ])
                @foreach (\App\Enums\TypeParametreSimple::parRubrique() as $rubrique => $parametres)
                    <div class="sb-sidenav-menu-heading">{{ $rubrique }}</div>
                    @foreach ($ecransDedies[$rubrique] ?? [] as $segment => $libelle)
                        <a href="{!! route('admin.parameters.referentiel.'.$segment.'.list') !!}"
                            class="nav-link {!! Route::is('admin.parameters.referentiel.'.$segment.'.*') ? 'active' : '' !!}">
                                {{ $libelle }}
                        </a>
                    @endforeach
                    @foreach ($parametres as $parametre)
                        <a href="{!! route('admin.parameters.referentiel.parametres-simples.list', $parametre) !!}"
                            class="nav-link {!! Route::is('admin.parameters.referentiel.parametres-simples.*') && request()->route('parametre') === $parametre ? 'active' : '' !!}">
                                {{ $parametre->libellePluriel() }}
                        </a>
                    @endforeach
                @endforeach
            @endcan
            @php($afficheLangues = is_super_admin() && config('multilingual.enabled'))
            @php($afficheReglages = auth()->user()->canAny(['manage app-settings coordonnees', 'manage app-settings contacts', 'manage app-settings informations-societe', 'manage app-settings administration-interface', 'manage app-settings gestion-parc']))
            @if ($afficheLangues || $afficheReglages)
                <div class="sb-sidenav-menu-heading">Application</div>
                @if ($afficheLangues)
                    <a href="{!! route('admin.parameters.languages.list') !!}"
                        class="nav-link {!! Route::is('admin.parameters.languages.*') ? ' active' : '' !!}">
                            {!! trans('multilingual::languages-parameter.navigation') !!}
                    </a>
                @endif
                @if ($afficheReglages)
                    <a href="{!! route('admin.parameters.app-settings.index') !!}"
                        class="nav-link {!! Route::is('admin.parameters.app-settings.*') ? 'active' : '' !!}">
                            {!! trans('navigation.app-settings') !!}
                    </a>
                @endif
            @endif
        </nav>
    </div>
@endcanany