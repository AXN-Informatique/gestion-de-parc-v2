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
        // Les 12 domaines de la fiche réelle, répartis en deux sections du sommaire.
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

        $sectionsDomaines = [
            'support' => ['titre' => 'Support & contrats', 'icone' => 'life-ring', 'meta' => 'Suivi du client : demandes, contrats, utilisateurs'],
            'parc' => ['titre' => 'Parc informatique', 'icone' => 'server', 'meta' => 'Inventaire du matériel, des logiciels et des procédures'],
        ];

        $initiales = collect(preg_split('/\s+/', trim((string) $client->raison_sociale)))
            ->filter()
            ->take(2)
            ->map(fn (string $mot): string => mb_strtoupper(mb_substr($mot, 0, 1)))
            ->implode('');

        $nombreRenseignes = fn (string $section): int => $domaines->where('section', $section)->where('total', '>', 0)->count();

        // Entrées du sommaire : l'ordre est celui de la page.
        $entrees = [
            ['id' => 'vue-ensemble', 'label' => 'Vue d’ensemble', 'icone' => 'gauge', 'compteur' => null],
            ['id' => 'support', 'label' => 'Support & contrats', 'icone' => 'life-ring', 'compteur' => $nombreRenseignes('support'), 'alerte' => $nombreDemandesInterventionsSansEtat > 0],
            ['id' => 'parc', 'label' => 'Parc informatique', 'icone' => 'server', 'compteur' => $nombreRenseignes('parc')],
            ['id' => 'historique', 'label' => 'Historique', 'icone' => 'clock-rotate-left', 'compteur' => $historiqueRecent->count()],
            ['id' => 'coordonnees', 'label' => 'Coordonnées', 'icone' => 'address-card', 'compteur' => null],
            ['id' => 'acces-extranet', 'label' => 'Accès extranet', 'icone' => 'key', 'compteur' => null],
            ['id' => 'validation', 'label' => 'Validation gestion de parc', 'icone' => 'badge-check', 'compteur' => null],
        ];
    @endphp

    @php
        $fvValidateur = $client->intervenant_validateur_id ? ($intervenants[$client->intervenant_validateur_id] ?? null) : null;
        $fvSiteWeb = $client->site_web ? (preg_match('#^https?://#i', $client->site_web) ? $client->site_web : 'https://'.$client->site_web) : null;
        $fvChamps = [
            'coordonnees' => [
                'titre' => 'Coordonnées',
                'meta' => 'Identité et moyens de contact du client',
                'champs' => [
                    ['n' => 'raison_sociale', 'l' => 'Raison sociale', 'max' => 100, 'req' => true],
                    ['n' => 'code_prospect', 'l' => 'Code prospect', 'max' => 255, 'c' => 6],
                    ['n' => 'adresse', 'l' => 'Adresse', 'max' => 100],
                    ['n' => 'code_postal', 'l' => 'Code postal', 'max' => 5, 'c' => 6],
                    ['n' => 'ville', 'l' => 'Ville', 'max' => 100],
                    ['n' => 'telephone', 'l' => 'Téléphone', 'max' => 10, 'c' => 6],
                    ['n' => 'fax', 'l' => 'Fax', 'max' => 10, 'c' => 6],
                    ['n' => 'site_web', 'l' => 'Site internet', 'max' => 100],
                    ['n' => 'email', 'l' => 'E-mail', 't' => 'email', 'max' => 100],
                    ['n' => 'email_complementaire', 'l' => 'E-mail complémentaire', 't' => 'email', 'max' => 255, 'h' => 'Destinataire supplémentaire des comptes rendus d’intervention.'],
                    ['n' => 'date_creation', 'l' => 'Date de création', 't' => 'readonly', 'h' => 'Fixée automatiquement à la création, non modifiable.', 'si' => 'existe'],
                ],
            ],
            'acces-extranet' => [
                'titre' => 'Accès extranet',
                'meta' => 'Comptes de connexion du client',
                'intro' => 'L’accès extranet est porté par l’entreprise : un compte « utilisateur » partagé et, en mode « Administrateur + Utilisateur », un second compte « administrateur client ».',
                'champs' => [
                    ['n' => 'identifiant_connexion', 'l' => 'Identifiant de connexion', 'max' => 20, 'req' => true, 'auto' => 'off'],
                    ['n' => 'mot_de_passe', 'l' => 'Mot de passe', 't' => 'password', 'max' => 255, 'req' => 'creation', 'h' => 'Laisser vide pour conserver le mot de passe actuel.', 'hsi' => 'existe'],
                    ['n' => 'est_complexe', 'l' => 'Administrateur + Utilisateur', 't' => 'switch', 'titre' => 'Mode d’utilisation', 'h' => 'Décoché : « Utilisateur seulement ».'],
                    ['n' => 'identifiant_connexion_administrateur', 'l' => 'Identifiant administrateur', 'max' => 20, 'auto' => 'off', 'sep' => 'Compte administrateur client : à renseigner uniquement en mode « Administrateur + Utilisateur ».'],
                    ['n' => 'mot_de_passe_administrateur', 'l' => 'Mot de passe administrateur', 't' => 'password', 'max' => 255, 'h' => 'Laisser vide pour conserver le mot de passe actuel.', 'hsi' => 'existe'],
                    ['n' => 'email_administrateur', 'l' => 'E-mail administrateur', 't' => 'email', 'max' => 100],
                ],
            ],
            'validation' => [
                'titre' => 'Validation de la gestion de parc',
                'meta' => 'Intervenant AXN et date de validation',
                'champs' => [
                    ['n' => 'intervenant_validateur_id', 'l' => 'Intervenant AXN validateur', 't' => 'select'],
                    ['n' => 'date_validation', 'l' => 'Date de validation', 't' => 'date'],
                ],
            ],
        ];
    @endphp
    <div class="fiche-contexte">
        <div class="nav fv-tabs" role="tablist" aria-orientation="vertical" aria-label="Sections de la fiche client">
            @foreach ($entrees as $entree)
                <button type="button" role="tab" id="fiche-tab-{{ $entree['id'] }}" @class(['nav-link', 'active' => $loop->first])
                    data-bs-toggle="pill" data-bs-target="#fiche-pane-{{ $entree['id'] }}" aria-controls="fiche-pane-{{ $entree['id'] }}"
                    aria-selected="{{ $loop->first ? 'true' : 'false' }}" @if (! $loop->first) tabindex="-1" @endif
                    @if ($entree['compteur'] !== null) aria-label="{{ $entree['label'] }}, {{ $entree['compteur'] }}" @endif>
                    <i class="fa-light fa-{{ $entree['icone'] }} fa-fw" aria-hidden="true"></i>
                    <span class="fv-tab-label">{{ $entree['label'] }}</span>
                    @if ($entree['compteur'] !== null)
                        <span @class(['fv-count', 'fv-count--alert' => $entree['alerte'] ?? false]) aria-hidden="true">{{ $entree['compteur'] }}</span>
                    @endif
                </button>
            @endforeach
        </div>
        <div class="tab-content fv-main">
            <div class="tab-pane active" id="fiche-pane-vue-ensemble" role="tabpanel" aria-labelledby="fiche-tab-vue-ensemble" tabindex="0">
                @php $fvAlertes = $domaines->where('alerte', true); @endphp
                <div class="card">
                    <div class="card-header card-section-header align-items-center">
                        <h2 class="card-title h5 mb-0">Points d’attention</h2>
                        <span class="card-meta">Demandes et contrats à surveiller</span>
                    </div>
                    @if ($fvAlertes->isNotEmpty())
                        <ul class="list-group list-group-flush">
                            @foreach ($fvAlertes as $d)
                                <li class="list-group-item d-flex flex-wrap align-items-center gap-2 gap-md-3">
                                    <i class="fa-light fa-{{ $d['icone'] }} fa-fw" aria-hidden="true"></i>
                                    <span class="fw-semibold">{{ $d['label'] }}</span>
                                    <span class="status-dot status-dot--warning">{{ $d['detail'] ?? $d['total'] }}</span>
                                    <a href="{{ $d['route'] }}" class="ms-auto text-decoration-none">Ouvrir <i class="fa-light fa-arrow-right" aria-hidden="true"></i></a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="card-body text-body-secondary">Rien à signaler sur les demandes d’intervention et les contrats.</div>
                    @endif
                </div>
                <div class="card mt-3">
                    <div class="card-header card-section-header align-items-center">
                        <h2 class="card-title h5 mb-0">Derniers événements</h2>
                        <span class="card-meta">Dossier du client</span>
                    </div>
                    @if ($historiqueRecent->isNotEmpty())
                        <ul class="list-group list-group-flush">
                            @foreach ($historiqueRecent->take(5) as $evenement)
                                <li class="fv-histo__item list-group-item d-flex">
                                    <span class="fv-histo__date font-monospace">{{ $evenement['date']?->format('d/m/Y') }}</span>
                                    <a href="{{ $evenement['route'] }}" class="text-decoration-none">{{ $evenement['label'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="card-body text-body-secondary">Aucun événement récent pour ce client.</div>
                    @endif
                </div>
            </div>
            @foreach ($sectionsDomaines as $fvSecId => $fvSec)
                @php
                    $fvDom = $domaines->where('section', $fvSecId);
                    $fvRens = $fvDom->where('total', '>', 0)->sortByDesc('total');
                    $fvVides = $fvDom->where('total', 0);
                @endphp
                <div class="tab-pane" id="fiche-pane-{{ $fvSecId }}" role="tabpanel" aria-labelledby="fiche-tab-{{ $fvSecId }}" tabindex="0">
                    <div class="card">
                        <div class="card-header card-section-header align-items-center">
                            <h2 class="card-title h5 mb-0">{{ $fvSec['titre'] }}</h2>
                            <span class="card-meta">{{ $fvSec['meta'] }}</span>
                        </div>
                        <ul class="fv-rows">
                            @foreach ($fvDom->sortByDesc('total') as $d)
                                <li @class(['fv-rows__item', 'fv-rows__item--vide' => $d['total'] === 0])>
                                    <span @class(['card-domain__icon', 'card-domain__icon--alert' => $d['alerte']])><i class="fa-light fa-{{ $d['icone'] }}" aria-hidden="true"></i></span>
                                    <div class="fv-rows__txt">
                                        <a href="{{ $d['route'] }}" class="fw-semibold text-decoration-none">{{ $d['label'] }}</a>
                                        @if ($d['detail'])
                                            <span @class(['status-dot', 'status-dot--warning' => $d['alerte']])>{{ $d['detail'] }}</span>
                                        @elseif ($d['total'] === 0)
                                            <span class="small text-body-secondary">Aucun</span>
                                        @endif
                                    </div>
                                    <span class="fv-rows__n">{{ $d['total'] }}</span>
                                    @if ($d['tiroir'])
                                        <button type="button" class="btn btn-sm btn-outline-secondary position-relative z-2"
                                            data-bs-toggle="offcanvas" data-bs-target="#client-domain-drawer" aria-label="Aperçu : {{ $d['label'] }}"
                                            onclick="Livewire.dispatch('ouvrir-domaine-client', { domaine: '{{ $d['cle'] }}' })">
                                            <i class="fa-light fa-eye" aria-hidden="true"></i><span class="fv-btn-txt"> Aperçu</span>
                                        </button>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endforeach
            <div class="tab-pane" id="fiche-pane-historique" role="tabpanel" aria-labelledby="fiche-tab-historique" tabindex="0">
                <div class="card">
                    <div class="card-header card-section-header align-items-center">
                        <h2 class="card-title h5 mb-0">Historique récent</h2>
                        <span class="card-meta">Derniers événements du dossier</span>
                    </div>
                    @if ($historiqueRecent->isNotEmpty())
                        <ul class="list-group list-group-flush">
                            @foreach ($historiqueRecent as $evenement)
                                <li class="fv-histo__item list-group-item d-flex">
                                    <span class="fv-histo__date font-monospace">{{ $evenement['date']?->format('d/m/Y') }}</span>
                                    <a href="{{ $evenement['route'] }}" class="text-decoration-none">{{ $evenement['label'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="card-body text-body-secondary">Aucun événement récent pour ce client.</div>
                    @endif
                </div>
            </div>
            <div class="tab-pane" id="fiche-pane-coordonnees" role="tabpanel" aria-labelledby="fiche-tab-coordonnees" tabindex="0">
                <div class="card">
                    <div class="card-header card-section-header align-items-center">
                        <div><h2 class="card-title h5 mb-0">Coordonnées</h2><span class="card-meta d-block">Identité et moyens de contact du client</span></div>
                        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="offcanvas" data-bs-target="#fiche-edition" aria-controls="fiche-edition" data-fiche-section="coordonnees"><i class="fa-light fa-pen" aria-hidden="true"></i> Modifier</button>
                    </div>
                    <div class="card-body">
                        <dl class="fv-dl">
                            <div><dt>Raison sociale</dt><dd>{{ $client->raison_sociale }}</dd></div>
                            <div><dt>Code prospect</dt><dd>{{ $client->code_prospect ?: '—' }}</dd></div>
                            <div><dt>Adresse</dt><dd>@if ($client->adresse || $client->code_postal || $client->ville)@if ($client->adresse){{ $client->adresse }}<br>@endif{{ $client->code_postal }} {{ $client->ville }}@else—@endif</dd></div>
                            <div><dt>Téléphone</dt><dd>{{ $client->telephone ?: '—' }}</dd></div>
                            <div><dt>Fax</dt><dd>{{ $client->fax ?: '—' }}</dd></div>
                            <div><dt>Site internet</dt><dd>@if ($fvSiteWeb)<a href="{{ $fvSiteWeb }}" target="_blank" rel="noopener noreferrer">{{ $client->site_web }}</a>@else—@endif</dd></div>
                            <div><dt>E-mail</dt><dd>@if ($client->email)<a href="mailto:{{ $client->email }}">{{ $client->email }}</a>@else—@endif</dd></div>
                            <div><dt>E-mail complémentaire</dt><dd>{{ $client->email_complementaire ?: '—' }}</dd></div>
                            <div><dt>Date de création</dt><dd>{{ $client->date_creation?->format('d/m/Y') ?? '—' }}</dd></div>
                        </dl>
                    </div>
                </div>
            </div>
            <div class="tab-pane" id="fiche-pane-acces-extranet" role="tabpanel" aria-labelledby="fiche-tab-acces-extranet" tabindex="0">
                <div class="card">
                    <div class="card-header card-section-header align-items-center">
                        <div><h2 class="card-title h5 mb-0">Accès extranet</h2><span class="card-meta d-block">Comptes de connexion du client</span></div>
                        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="offcanvas" data-bs-target="#fiche-edition" aria-controls="fiche-edition" data-fiche-section="acces-extranet"><i class="fa-light fa-pen" aria-hidden="true"></i> Modifier</button>
                    </div>
                    <div class="card-body">
                        <dl class="fv-dl">
                            <div><dt>Identifiant de connexion</dt><dd>{{ $client->identifiant_connexion ?: '—' }}</dd></div>
                            <div><dt>Mode d’utilisation</dt><dd>{{ $client->est_complexe ? 'Administrateur + Utilisateur' : 'Utilisateur seulement' }}</dd></div>
                            <div><dt>Identifiant administrateur</dt><dd>{{ $client->identifiant_connexion_administrateur ?: '—' }}</dd></div>
                            <div><dt>E-mail administrateur</dt><dd>{{ $client->email_administrateur ?: '—' }}</dd></div>
                        </dl>
                    </div>
                </div>
            </div>
            <div class="tab-pane" id="fiche-pane-validation" role="tabpanel" aria-labelledby="fiche-tab-validation" tabindex="0">
                <div class="card">
                    <div class="card-header card-section-header align-items-center">
                        <div><h2 class="card-title h5 mb-0">Validation gestion de parc</h2><span class="card-meta d-block">Intervenant AXN et date de validation</span></div>
                        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="offcanvas" data-bs-target="#fiche-edition" aria-controls="fiche-edition" data-fiche-section="validation"><i class="fa-light fa-pen" aria-hidden="true"></i> Modifier</button>
                    </div>
                    <div class="card-body">
                        <dl class="fv-dl">
                            <div><dt>Intervenant AXN validateur</dt><dd>{{ $fvValidateur ?: '—' }}</dd></div>
                            <div><dt>Date de validation</dt><dd>{{ $client->date_validation?->format('d/m/Y') ?? 'Non validé' }}</dd></div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
        <aside class="fv-ctx" aria-label="Contexte du client">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="client-avatar" aria-hidden="true">{{ $initiales }}</div>
                        <div class="client-identity__text">
                            <div class="fw-semibold client-name text-break">{{ $client->raison_sociale }}</div>
                            <span @class(['status-dot', 'status-dot--success' => $client->actif])>{{ $client->actif ? 'Client actif' : 'Archivé' }}</span>
                        </div>
                    </div>
                    <dl class="fv-stack">
                        <div><dt>Adresse</dt><dd>@if ($client->adresse || $client->code_postal || $client->ville)@if ($client->adresse){{ $client->adresse }}<br>@endif{{ $client->code_postal }} {{ $client->ville }}@else—@endif</dd></div>
                        <div><dt>Téléphone</dt><dd>{{ $client->telephone ?: '—' }}</dd></div>
                        <div><dt>E-mail</dt><dd>@if ($client->email)<a href="mailto:{{ $client->email }}">{{ $client->email }}</a>@else—@endif</dd></div>
                        <div><dt>Client depuis</dt><dd>{{ $client->date_creation?->format('d/m/Y') ?? '—' }}</dd></div>
                        <div><dt>Validation du parc</dt><dd>@if ($client->date_validation || $fvValidateur){{ $client->date_validation?->format('d/m/Y') }}@if ($fvValidateur) <span class="text-body-secondary">({{ $fvValidateur }})</span>@endif@else Non validé @endif</dd></div>
                    </dl>
                </div>
                <div class="card-footer">
                    <button type="button" class="btn btn-primary w-100" data-bs-toggle="offcanvas" data-bs-target="#fiche-edition" aria-controls="fiche-edition" data-fiche-section="coordonnees"><i class="fa-light fa-pen" aria-hidden="true"></i> Modifier la fiche</button>
                </div>
            </div>
            <div class="card">
                <div class="card-body">
                    <dl class="fv-kpis">
                        <div><dt>Demandes</dt><dd>{{ $nombreDemandesInterventions }}</dd></div>
                        <div><dt>Sans état</dt><dd>{{ $nombreDemandesInterventionsSansEtat }}</dd></div>
                        <div><dt>Contrats en cours</dt><dd>{{ $nombreContratsMaintenanceEnCours }}</dd></div>
                        <div><dt>Postes actifs</dt><dd>{{ $nombrePostesActifs }}</dd></div>
                    </dl>
                </div>
            </div>
        </aside>
        <div class="offcanvas offcanvas-end fv-drawer" tabindex="-1" id="fiche-edition" aria-labelledby="fiche-edition-titre">
            <div class="offcanvas-header border-bottom">
                <h2 class="offcanvas-title h5" id="fiche-edition-titre">Modifier la fiche · {{ $client->raison_sociale }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Fermer"></button>
            </div>
            <form action="#" method="POST" accept-charset="UTF-8" novalidate class="fv-form">
                <div class="offcanvas-body">
                    @foreach ($fvChamps as $fvCle => $fvSection)
                        <section class="card" id="fiche-edit-{{ $fvCle }}" aria-labelledby="fiche-edit-{{ $fvCle }}-titre">
                            <div class="card-header card-section-header">
                                <h3 class="card-title h5 mb-0" id="fiche-edit-{{ $fvCle }}-titre">{{ $fvSection['titre'] }}</h3>
                                <span class="card-meta">{{ $fvSection['meta'] }}</span>
                            </div>
                            <div class="card-body">
                                @isset($fvSection['intro'])
                                    <p class="text-body-secondary">{{ $fvSection['intro'] }}</p>
                                @endisset
                                <div class="row">
                                    @foreach ($fvSection['champs'] as $fvChamp)
                                        @continue(($fvChamp['si'] ?? null) === 'existe' && ! $client->exists)
                                        @php
                                            $fvId = 'fiche-'.$fvChamp['n'];
                                            $fvType = $fvChamp['t'] ?? 'text';
                                            $fvHtmlType = ['readonly' => 'text'][$fvType] ?? $fvType;
                                            $fvRequis = ($fvChamp['req'] ?? false) === true || (($fvChamp['req'] ?? false) === 'creation' && ! $client->exists);
                                            $fvAide = (! isset($fvChamp['hsi']) || $client->exists) ? ($fvChamp['h'] ?? null) : null;
                                            $fvBrut = in_array($fvType, ['password', 'select'], true) ? null : $client->{$fvChamp['n']};
                                            $fvValeur = match ($fvType) {
                                                'readonly' => $fvBrut?->format('d/m/Y'),
                                                'date' => $fvBrut?->format('Y-m-d'),
                                                default => $fvBrut,
                                            };
                                        @endphp
                                        @isset($fvChamp['sep'])
                                            <div class="col-12">
                                                <hr>
                                                <p class="text-body-secondary">{{ $fvChamp['sep'] }}</p>
                                            </div>
                                        @endisset
                                        <div class="col-{{ $fvChamp['c'] ?? 12 }} col-sm-6">
                                            <div class="mb-3">
                                                @if ($fvType === 'switch')
                                                    <span class="form-label d-block">{{ $fvChamp['titre'] }}</span>
                                                    <div class="form-check form-switch">
                                                        <input type="checkbox" name="{{ $fvChamp['n'] }}" id="{{ $fvId }}" value="1"
                                                            class="form-check-input" @checked($client->{$fvChamp['n']}) />
                                                        <label for="{{ $fvId }}" class="form-check-label">{{ $fvChamp['l'] }}</label>
                                                    </div>
                                                @else
                                                    <label for="{{ $fvId }}" class="form-label">{{ $fvChamp['l'] }} @if ($fvRequis)<x-required-field-marker />@endif</label>
                                                    @if ($fvType === 'select')
                                                        <select name="{{ $fvChamp['n'] }}" id="{{ $fvId }}" class="form-select">
                                                            <option value="">—</option>
                                                            @foreach ($intervenants as $intervenantId => $intervenantNom)
                                                                <option value="{{ $intervenantId }}" @selected($client->intervenant_validateur_id == $intervenantId)>{{ $intervenantNom }}</option>
                                                            @endforeach
                                                        </select>
                                                    @else
                                                        <input type="{{ $fvHtmlType }}" id="{{ $fvId }}" class="form-control"
                                                            @unless ($fvType === 'readonly') name="{{ $fvChamp['n'] }}" @endunless
                                                            @isset($fvChamp['max']) maxlength="{{ $fvChamp['max'] }}" @endisset
                                                            @if ($fvType !== 'password') value="{{ $fvValeur }}" @endif
                                                            @if ($fvType === 'password') autocomplete="new-password" @elseif (isset($fvChamp['auto'])) autocomplete="{{ $fvChamp['auto'] }}" @endif
                                                            @required($fvRequis)
                                                            @if ($fvType === 'readonly') readonly disabled @endif />
                                                    @endif
                                                @endif
                                                @if ($fvAide)
                                                    <div class="form-text">{{ $fvAide }}</div>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </section>
                    @endforeach
                </div>
                <div class="form-savebar">
                    <div class="btn-group me-auto" role="group">
                        <x-btn-save />
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Annuler</button>
                    </div>
                    <div class="small text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
                </div>
            </form>
        </div>
        <script>
            (function () {
                var tiroir = document.getElementById('fiche-edition');
                if (!tiroir) {
                    return;
                }
                tiroir.addEventListener('shown.bs.offcanvas', function (evenement) {
                    var cle = evenement.relatedTarget && evenement.relatedTarget.getAttribute('data-fiche-section');
                    var section = cle ? document.getElementById('fiche-edit-' + cle) : null;
                    if (!section) {
                        return;
                    }
                    var reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    section.scrollIntoView({ block: 'start', behavior: reduit ? 'auto' : 'smooth' });
                    var champ = section.querySelector('input:not([disabled]):not([type=hidden]), select');
                    if (champ) {
                        champ.focus({ preventScroll: true });
                    }
                });
            })();
        </script>
    </div>

    {{-- Tiroir Livewire : hors de l'élément de la fiche --}}
    <livewire:client-domain-drawer :client="$client" />

    @include('admin.maquettes.fiche-client.partials.switcher')
@endsection
