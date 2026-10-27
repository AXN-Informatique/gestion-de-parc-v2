@extends('layouts.admin', [
    'title' => 'Modifier un client',
    'titlePage' => 'Modifier un client',
    'titlePageComplement' => e($client->raison_sociale),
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
        // Un seul point de vérité pour les 12 domaines de la fiche client : évite
        // de répéter la même structure de carte 12 fois. « alerte » signale un
        // sous-compteur qui mérite d'être vu tout de suite (ex. demandes sans
        // état), par opposition aux sous-compteurs neutres (ex. « actif(s) »).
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

        $domainesRenseignes = $domaines->where('total', '>', 0);
        $domainesVides = $domaines->where('total', 0);

        // Deux sections plutôt qu'une grille plate : ce qui relève du suivi
        // client (support, contrats) remonte avant l'inventaire du parc, sans
        // perdre le tri par volume à l'intérieur de chaque section.
        $sections = [
            'Support & contrats' => $domainesRenseignes->where('section', 'support')->sortByDesc('total'),
            'Parc informatique' => $domainesRenseignes->where('section', 'parc')->sortByDesc('total'),
        ];

        // Initiales pour l'avatar de l'en-tête de fiche : deux premiers mots
        // de la raison sociale, sans dépendre d'un champ « contact » qui
        // n'existe pas sur ce modèle.
        $initiales = collect(preg_split('/\s+/', trim((string) $client->raison_sociale)))
            ->filter()
            ->take(2)
            ->map(fn (string $mot): string => mb_strtoupper(mb_substr($mot, 0, 1)))
            ->implode('');
    @endphp

    <div class="row g-3">
        {{-- Colonne gauche : identité et chiffres clés, collée sous le topnav --}}
        <div class="col-lg-4">
            <div class="sticky-identity">
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3">
                            <div class="client-avatar" aria-hidden="true">{{ $initiales }}</div>
                            <div class="client-identity__text">
                                <div class="fs-5 fw-semibold client-name text-break">{{ $client->raison_sociale }}</div>
                                <span @class(['status-dot', 'status-dot--success' => $client->actif])>
                                    {{ $client->actif ? 'Client actif' : 'Archivé' }}
                                </span>
                            </div>
                        </div>
                        @if ($client->ville || $client->telephone || $client->email)
                            <ul class="list-unstyled small text-body-secondary mt-3 mb-0 d-grid gap-1">
                                @if ($client->ville)
                                    <li><i class="fa-light fa-location-dot fa-fw"></i> {{ $client->code_postal }} {{ $client->ville }}</li>
                                @endif
                                @if ($client->telephone)
                                    <li><i class="fa-light fa-phone fa-fw"></i> {{ $client->telephone }}</li>
                                @endif
                                @if ($client->email)
                                    <li class="text-break"><i class="fa-light fa-envelope fa-fw"></i> {{ $client->email }}</li>
                                @endif
                            </ul>
                        @endif
                    </div>
                    <div class="card-facts">
                        <div>
                            <div class="card-facts__label">Demandes</div>
                            <div class="card-facts__value font-monospace">{{ $nombreDemandesInterventions }}</div>
                        </div>
                        <div>
                            <div class="card-facts__label">Sans état</div>
                            <div class="card-facts__value font-monospace">{{ $nombreDemandesInterventionsSansEtat }}</div>
                        </div>
                        <div>
                            <div class="card-facts__label">Client depuis</div>
                            <div class="card-facts__value">{{ $client->date_creation?->format('Y') ?? '—' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Colonne droite : domaines, historique puis formulaire --}}
        <div class="col-lg-8">
            @foreach ($sections as $titreSection => $domainesSection)
                @continue($domainesSection->isEmpty())
                <div class="text-uppercase text-body-secondary small fw-semibold mb-2 mt-3">{{ $titreSection }}</div>
                <div class="row g-3 mb-3">
                    @foreach ($domainesSection as $domaine)
                        <div class="col-md-6 col-xl-4">
                            {{-- z-2 sur le bouton Aperçu : le pseudo-élément ::after du
                                 stretched-link a un z-index:1 explicite (Bootstrap),
                                 position-relative seul ne suffit donc pas à repasser
                                 le bouton au-dessus. --}}
                            <div @class([
                                'card card-domain h-100 position-relative',
                                'border-warning' => $domaine['alerte'],
                            ])>
                                <div class="card-body">
                                    <div class="d-flex align-items-center gap-2">
                                        <span @class(['card-domain__icon', 'card-domain__icon--alert' => $domaine['alerte']])>
                                            <i class="fa-light fa-{{ $domaine['icone'] }}"></i>
                                        </span>
                                        <a href="{{ $domaine['route'] }}" class="fw-semibold text-decoration-none stretched-link">
                                            {{ $domaine['label'] }}
                                        </a>
                                    </div>
                                    <div class="card-domain__value">{{ $domaine['total'] }}</div>
                                    @if ($domaine['detail'])
                                        @if ($domaine['alerte'])
                                            <span class="status-dot status-dot--warning">{{ $domaine['detail'] }}</span>
                                        @else
                                            <div class="card-domain__detail">{{ $domaine['detail'] }}</div>
                                        @endif
                                    @endif
                                    @if ($domaine['tiroir'])
                                        <div class="mt-2">
                                            <button type="button" class="btn btn-sm btn-outline-secondary position-relative z-2"
                                                data-bs-toggle="offcanvas" data-bs-target="#client-domain-drawer"
                                                onclick="Livewire.dispatch('ouvrir-domaine-client', { domaine: '{{ $domaine['cle'] }}' })">
                                                <i class="fa-light fa-eye"></i> Aperçu
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            </div><!-- .card -->
                        </div>
                    @endforeach
                </div><!-- .row -->
            @endforeach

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
                </div><!-- .card -->
            @endif

            <livewire:client-domain-drawer :client="$client" />

            @if ($domainesVides->isNotEmpty())
                <button type="button" class="btn btn-link btn-sm text-body-secondary ps-0 mb-2"
                    data-bs-toggle="collapse" data-bs-target="#domaines-vides" aria-expanded="false" aria-controls="domaines-vides">
                    <i class="fa-light fa-chevron-down"></i>
                    Afficher aussi les domaines sans données pour ce client ({{ $domainesVides->count() }})
                </button>

                <div class="collapse mb-3" id="domaines-vides">
                    <div class="card">
                        <ul class="list-group list-group-flush">
                            @foreach ($domainesVides as $domaine)
                                <li class="list-group-item d-flex align-items-center gap-3 text-body-secondary">
                                    <i class="fa-light fa-{{ $domaine['icone'] }} client-domain-empty__icon"></i>
                                    <span class="flex-shrink-0">{{ $domaine['label'] }}</span>
                                    <span class="fst-italic">aucun</span>
                                    <a href="{{ $domaine['route'] }}" class="ms-auto">+ ajouter</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <form action="{{ route('admin.clients.update', $client) }}" method="POST" accept-charset="UTF-8" novalidate>
                @csrf
                @method('PUT')
                @include('admin.clients.partials.form')
            </form>
        </div>
    </div>
@endsection
