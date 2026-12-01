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
                     simples, regroupés par rubrique ; rubriques et entrées par
                     ordre alphabétique (accents ignorés). --}}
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
                @php($cleDeTri = fn (string $libelle): string => mb_strtolower(\Illuminate\Support\Str::ascii($libelle)))
                @php($rubriques = collect(\App\Enums\TypeParametreSimple::parRubrique())
                    ->map(fn (array $parametres, string $rubrique) => collect($ecransDedies[$rubrique] ?? [])
                        ->map(fn (string $libelle, string $segment): array => [
                            'libelle' => $libelle,
                            'url' => route('admin.parameters.referentiel.'.$segment.'.list'),
                            'actif' => Route::is('admin.parameters.referentiel.'.$segment.'.*'),
                        ])
                        ->values()
                        ->merge(array_map(fn (\App\Enums\TypeParametreSimple $parametre): array => [
                            'libelle' => $parametre->libellePluriel(),
                            'url' => route('admin.parameters.referentiel.parametres-simples.list', $parametre),
                            'actif' => Route::is('admin.parameters.referentiel.parametres-simples.*') && request()->route('parametre') === $parametre,
                        ], $parametres))
                        ->sortBy(fn (array $entree): string => $cleDeTri($entree['libelle'])))
                    ->sortKeysUsing(fn (string $a, string $b): int => strcmp($cleDeTri($a), $cleDeTri($b))))
                @foreach ($rubriques as $rubrique => $entrees)
                    <div class="sb-sidenav-menu-heading">{{ $rubrique }}</div>
                    @foreach ($entrees as $entree)
                        <a href="{!! $entree['url'] !!}" class="nav-link {!! $entree['actif'] ? 'active' : '' !!}">
                            {{ $entree['libelle'] }}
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