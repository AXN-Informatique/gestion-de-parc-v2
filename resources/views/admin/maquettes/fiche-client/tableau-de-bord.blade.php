@extends('layouts.admin', [
    'title' => 'Maquette de la fiche client',
    'titlePage' => 'Modifier un client',
    'titlePageComplement' => $client->raison_sociale,
    'breadcrumbs' => false,
])
@section('context-zone-second')
    <div class="btn-group" role="group">
        <a href="{{ route('admin.clients.demandes-interventions.create', $client) }}" class="btn btn-primary">
            <i class="fa-light fa-plus"></i> Nouvelle demande d’intervention
        </a>
        <x-btn-create
            :url="route('admin.clients.create')"
            title="Ajouter un client" />
        <x-btn-back-list :url="route('admin.clients.list', session('clients-qs', []))" />
    </div>
@endsection

@section('content')
    @php
        // Les 12 domaines de la fiche réelle, affichés en liste compacte.
        $domaines = collect([
            [
                'label' => 'Services internes',
                'icone' => 'sitemap',
                'route' => route('admin.clients.services.list', $client),
                'total' => $services->count(),
                'detail' => $services->count() > 0 ? $services->where('actif', true)->count().' actif(s)' : null,
                'section' => 'parc',
            ],
            [
                'label' => 'Sites',
                'icone' => 'location-dot',
                'route' => route('admin.clients.sites.list', $client),
                'total' => $sites->count(),
                'detail' => $sites->count() > 0 ? $sites->where('actif', true)->count().' actif(s)' : null,
                'section' => 'parc',
            ],
            [
                'label' => 'Annuaire des utilisateurs',
                'icone' => 'address-book',
                'route' => route('admin.clients.utilisateurs.list', $client),
                'total' => $nombreUtilisateurs,
                'detail' => null,
                'section' => 'support',
            ],
            [
                'cle' => 'postes',
                'label' => 'Postes',
                'icone' => 'desktop',
                'route' => route('admin.clients.postes.list', $client),
                'total' => $nombrePostes,
                'detail' => $nombrePostes > 0 ? $nombrePostesActifs.' actif(s)' : null,
                'tiroir' => true,
                'section' => 'parc',
            ],
            [
                'cle' => 'imprimantes',
                'label' => 'Imprimantes',
                'icone' => 'print',
                'route' => route('admin.clients.imprimantes.list', $client),
                'total' => $nombreImprimantes,
                'detail' => $nombreImprimantes > 0 ? $nombreImprimantesActives.' active(s)' : null,
                'tiroir' => true,
                'section' => 'parc',
            ],
            [
                'label' => 'Logiciels',
                'icone' => 'compact-disc',
                'route' => route('admin.clients.logiciels.list', $client),
                'total' => $nombreLogiciels,
                'detail' => $nombreLogiciels > 0 ? $nombreLogicielsActifs.' active(s)' : null,
                'section' => 'parc',
            ],
            [
                'label' => 'Éléments réseau',
                'icone' => 'network-wired',
                'route' => route('admin.clients.elements-reseau.list', $client),
                'total' => $nombreElementsReseau,
                'detail' => $nombreElementsReseau > 0 ? $nombreElementsReseauActifs.' actif(s)' : null,
                'section' => 'parc',
            ],
            [
                'label' => 'Éléments télécom',
                'icone' => 'phone-office',
                'route' => route('admin.clients.elements-telecom.list', $client),
                'total' => $nombreElementsTelecom,
                'detail' => $nombreElementsTelecom > 0 ? $nombreElementsTelecomActifs.' actif(s)' : null,
                'section' => 'parc',
            ],
            [
                'label' => 'Procédures',
                'icone' => 'book',
                'route' => route('admin.clients.procedures.list', $client),
                'total' => $nombreProcedures,
                'detail' => $nombreProcedures > 0 ? $nombreProceduresVisibles.' visible(s) client' : null,
                'section' => 'parc',
            ],
            [
                'label' => 'Demandes d’intervention',
                'icone' => 'clipboard-list-check',
                'route' => route('admin.clients.demandes-interventions.list', $client),
                'total' => $nombreDemandesInterventions,
                'detail' => $nombreDemandesInterventionsSansEtat > 0 ? $nombreDemandesInterventionsSansEtat.' sans état' : null,
                'alerte' => $nombreDemandesInterventionsSansEtat > 0,
                'section' => 'support',
            ],
            [
                'label' => 'Contrats de maintenance',
                'icone' => 'file-contract',
                'route' => route('admin.clients.contrats-maintenance.list', $client),
                'total' => $nombreContratsMaintenance,
                'detail' => $nombreContratsMaintenance > 0 ? $nombreContratsMaintenanceEnCours.' en cours' : null,
                'alerte' => $nombreContratsMaintenance > 0 && $nombreContratsMaintenanceEnCours === 0,
                'section' => 'support',
            ],
            [
                'label' => 'Objets de compte-rendu',
                'icone' => 'tags',
                'route' => route('admin.clients.objets-compte-rendu.list', $client),
                'total' => $nombreObjetsCompteRendu,
                'detail' => $nombreObjetsCompteRendu > 0 ? $nombreObjetsCompteRenduActifs.' actif(s)' : null,
                'section' => 'support',
            ],
        ])->map(fn (array $domaine): array => $domaine + ['alerte' => false, 'tiroir' => false]);

        $groupes = [
            'Support & contrats' => $domaines->where('section', 'support'),
            'Parc informatique' => $domaines->where('section', 'parc'),
        ];

        $initiales = collect(preg_split('/\s+/', trim((string) $client->raison_sociale)))
            ->filter()
            ->take(2)
            ->map(fn (string $mot): string => mb_strtoupper(mb_substr($mot, 0, 1)))
            ->implode('');

        $validateur = $client->intervenant_validateur_id ? ($intervenants[$client->intervenant_validateur_id] ?? null) : null;
        $siteWeb = $client->site_web
            ? (preg_match('#^https?://#i', $client->site_web) ? $client->site_web : 'https://'.$client->site_web)
            : null;
    @endphp

    {{-- Chiffres clés --}}
    <div class="card kpi-strip mb-3">
        @include('admin.partials.kpi-strip-item', [
            'label' => 'Demandes d’intervention',
            'value' => $nombreDemandesInterventions,
            'icon' => 'clipboard-list-check',
            'tone' => $nombreDemandesInterventionsSansEtat > 0 ? 'warning' : null,
            'status' => $nombreDemandesInterventionsSansEtat > 0
                ? ['label' => $nombreDemandesInterventionsSansEtat.' sans état', 'tone' => 'warning']
                : null,
            'href' => route('admin.clients.demandes-interventions.list', $client),
        ])
        @include('admin.partials.kpi-strip-item', [
            'label' => 'Contrats en cours',
            'value' => $nombreContratsMaintenanceEnCours,
            'icon' => 'file-contract',
            'footnote' => $nombreContratsMaintenance.' au total',
            'href' => route('admin.clients.contrats-maintenance.list', $client),
        ])
        @include('admin.partials.kpi-strip-item', [
            'label' => 'Postes actifs',
            'value' => $nombrePostesActifs,
            'icon' => 'desktop',
            'footnote' => $nombrePostes.' au total',
            'href' => route('admin.clients.postes.list', $client),
        ])
        @include('admin.partials.kpi-strip-item', [
            'label' => 'Logiciels actifs',
            'value' => $nombreLogicielsActifs,
            'icon' => 'compact-disc',
            'footnote' => $nombreLogiciels.' au total',
            'href' => route('admin.clients.logiciels.list', $client),
        ])
        @include('admin.partials.kpi-strip-item', [
            'label' => 'Utilisateurs',
            'value' => $nombreUtilisateurs,
            'icon' => 'address-book',
            'href' => route('admin.clients.utilisateurs.list', $client),
        ])
    </div>

    <div class="row g-3">
        {{-- Colonne principale : historique puis domaines --}}
        <div class="col-lg-8 order-2 order-lg-1">
            @if ($historiqueRecent->isNotEmpty())
                <div class="card mb-3">
                    <div class="card-header">
                        <h2 class="card-title h5 mb-0">Historique récent</h2>
                    </div>
                    <ul class="list-group list-group-flush">
                        @foreach ($historiqueRecent as $evenement)
                            <li class="list-group-item d-flex align-items-center gap-3">
                                <span class="text-body-secondary font-monospace small text-nowrap">
                                    {{ $evenement['date']?->format('d/m/Y') }}
                                </span>
                                <a href="{{ $evenement['route'] }}" class="text-decoration-none">{{ $evenement['label'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title h5 mb-0">Domaines</h2>
                </div>
                @foreach ($groupes as $titreGroupe => $domainesGroupe)
                    <h3 class="fiche-tableau-de-bord__group-title">{{ $titreGroupe }}</h3>
                    <ul class="list-group list-group-flush">
                        @foreach ($domainesGroupe as $domaine)
                            <li class="list-group-item fiche-tableau-de-bord__domain">
                                <span class="fiche-tableau-de-bord__domain-icon" aria-hidden="true"><i class="fa-light fa-{{ $domaine['icone'] }} fa-fw"></i></span>
                                <a href="{{ $domaine['route'] }}" class="fiche-tableau-de-bord__domain-label">{{ $domaine['label'] }}</a>
                                @if ($domaine['detail'])
                                    @if ($domaine['alerte'])
                                        <span class="status-dot status-dot--warning fiche-tableau-de-bord__domain-detail">{{ $domaine['detail'] }}</span>
                                    @else
                                        <span class="fiche-tableau-de-bord__domain-detail">{{ $domaine['detail'] }}</span>
                                    @endif
                                @endif
                                <span class="fiche-tableau-de-bord__domain-count">{{ $domaine['total'] }}</span>
                                @if ($domaine['tiroir'])
                                    <button type="button" class="btn btn-sm btn-outline-secondary"
                                        data-bs-toggle="offcanvas" data-bs-target="#client-domain-drawer"
                                        aria-label="Aperçu : {{ $domaine['label'] }}"
                                        onclick="Livewire.dispatch('ouvrir-domaine-client', { domaine: '{{ $domaine['cle'] }}' })">
                                        <i class="fa-light fa-eye"></i>
                                    </button>
                                @endif
                                <a href="{{ $domaine['route'] }}" class="btn btn-sm btn-outline-secondary"
                                    aria-label="Ouvrir : {{ $domaine['label'] }}">
                                    <i class="fa-light fa-arrow-right"></i>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
            <livewire:client-domain-drawer :client="$client" />
        </div>

        {{-- Colonne latérale : identité en lecture seule --}}
        <div class="col-lg-4 order-1 order-lg-2">
            <div class="card fiche-tableau-de-bord__identity">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="client-avatar" aria-hidden="true">{{ $initiales }}</div>
                        <div class="client-identity__text">
                            <h2 class="h5 mb-1 client-name text-break">{{ $client->raison_sociale }}</h2>
                            <span @class(['status-dot', 'status-dot--success' => $client->actif])>
                                {{ $client->actif ? 'Client actif' : 'Archivé' }}
                            </span>
                        </div>
                    </div>

                    <dl class="fiche-tableau-de-bord__facts">
                        <div>
                            <dt>Adresse</dt>
                            <dd>
                                @if ($client->adresse || $client->code_postal || $client->ville)
                                    @if ($client->adresse){{ $client->adresse }}<br>@endif
                                    {{ $client->code_postal }} {{ $client->ville }}
                                @else
                                    —
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt>Téléphone</dt>
                            <dd>{{ $client->telephone ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt>E-mail</dt>
                            <dd class="text-break">
                                @if ($client->email)
                                    <a href="mailto:{{ $client->email }}">{{ $client->email }}</a>
                                @else
                                    —
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt>Site internet</dt>
                            <dd class="text-break">
                                @if ($siteWeb)
                                    <a href="{{ $siteWeb }}" target="_blank" rel="noopener noreferrer">{{ $client->site_web }}</a>
                                @else
                                    —
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt>Accès extranet</dt>
                            <dd>{{ $client->est_complexe ? 'Administrateur + Utilisateur' : 'Utilisateur seulement' }}</dd>
                        </div>
                        <div>
                            <dt>Client depuis</dt>
                            <dd>{{ $client->date_creation?->format('d/m/Y') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt>Validation du parc</dt>
                            <dd>
                                @if ($client->date_validation || $validateur)
                                    {{ $client->date_validation?->format('d/m/Y') }}
                                    @if ($validateur)<span class="text-body-secondary">({{ $validateur }})</span>@endif
                                @else
                                    Non validé
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>
                <div class="card-footer">
                    <button type="button" class="btn btn-primary w-100"
                        data-bs-toggle="offcanvas" data-bs-target="#fiche-tableau-de-bord-edition"
                        aria-controls="fiche-tableau-de-bord-edition">
                        <i class="fa-light fa-pen"></i> Modifier la fiche
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Tiroir d'édition : le formulaire complet, rien n'est soumis dans la maquette --}}
    <div class="offcanvas offcanvas-end fiche-tableau-de-bord__drawer" tabindex="-1"
        id="fiche-tableau-de-bord-edition" aria-labelledby="fiche-tableau-de-bord-edition-titre">
        <div class="offcanvas-header">
            <h2 class="offcanvas-title h5" id="fiche-tableau-de-bord-edition-titre">Modifier la fiche · {{ $client->raison_sociale }}</h2>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Fermer"></button>
        </div>
        <form action="#" method="POST" accept-charset="UTF-8" novalidate class="fiche-tableau-de-bord__form">
            <div class="offcanvas-body">
                @include('admin.maquettes.fiche-client.tableau-de-bord.formulaire')
            </div>
            <div class="fiche-tableau-de-bord__savebar">
                <div class="btn-group me-auto" role="group">
                    <x-btn-save />
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Annuler</button>
                </div>
                <div class="small text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
            </div>
        </form>
    </div>

    @include('admin.maquettes.fiche-client.partials.switcher')
@endsection
