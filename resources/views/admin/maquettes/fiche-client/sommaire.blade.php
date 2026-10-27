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

    <div class="fiche-sommaire">
        <div class="fiche-sommaire__rail">
            <div class="card fiche-sommaire__identity">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="client-avatar" aria-hidden="true">{{ $initiales }}</div>
                    <div class="client-identity__text">
                        <div class="fw-semibold client-name text-break">{{ $client->raison_sociale }}</div>
                        <span @class(['status-dot', 'status-dot--success' => $client->actif])>
                            {{ $client->actif ? 'Client actif' : 'Archivé' }}
                        </span>
                        <div class="small text-body-secondary">Client depuis {{ $client->date_creation?->format('Y') ?? '—' }}</div>
                    </div>
                </div>
            </div>

            <nav class="fiche-sommaire__nav" aria-label="Sommaire de la fiche client">
                <ul class="fiche-sommaire__list">
                    @foreach ($entrees as $entree)
                        <li>
                            <a href="#{{ $entree['id'] }}" class="fiche-sommaire__link" data-fiche-sommaire-lien="{{ $entree['id'] }}"
                                @if ($entree['compteur'] !== null) aria-label="{{ $entree['label'] }}, {{ $entree['compteur'] }}" @endif>
                                <i class="fa-light fa-{{ $entree['icone'] }} fa-fw" aria-hidden="true"></i>
                                <span class="fiche-sommaire__label">{{ $entree['label'] }}</span>
                                @if ($entree['compteur'] !== null)
                                    <span @class(['fiche-sommaire__count', 'fiche-sommaire__count--alert' => $entree['alerte'] ?? false]) aria-hidden="true">{{ $entree['compteur'] }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </div>

        <div class="fiche-sommaire__main">
            {{-- Vue d'ensemble --}}
            <section class="fiche-sommaire__ancre" id="vue-ensemble" aria-labelledby="vue-ensemble-titre">
                <div class="card">
                    <div class="card-header card-section-header">
                        <h2 class="card-title h5 mb-0" id="vue-ensemble-titre">Vue d’ensemble</h2>
                        <span class="card-meta">Chiffres clés et contact</span>
                    </div>
                    @if ($client->ville || $client->telephone || $client->email)
                        <ul class="list-unstyled small text-body-secondary px-3 pt-3 mb-0 d-flex flex-wrap gap-2 gap-md-4">
                            @if ($client->ville)
                                <li><i class="fa-light fa-location-dot fa-fw" aria-hidden="true"></i> {{ $client->code_postal }} {{ $client->ville }}</li>
                            @endif
                            @if ($client->telephone)
                                <li><i class="fa-light fa-phone fa-fw" aria-hidden="true"></i> {{ $client->telephone }}</li>
                            @endif
                            @if ($client->email)
                                <li class="text-break"><i class="fa-light fa-envelope fa-fw" aria-hidden="true"></i> {{ $client->email }}</li>
                            @endif
                        </ul>
                    @endif
                    <div class="card-facts mt-2">
                        <div>
                            <div class="card-facts__label">Demandes</div>
                            <div class="card-facts__value font-monospace">{{ $nombreDemandesInterventions }}</div>
                        </div>
                        <div>
                            <div class="card-facts__label">Sans état</div>
                            <div class="card-facts__value font-monospace">{{ $nombreDemandesInterventionsSansEtat }}</div>
                        </div>
                        <div>
                            <div class="card-facts__label">Contrats en cours</div>
                            <div class="card-facts__value font-monospace">{{ $nombreContratsMaintenanceEnCours }}</div>
                        </div>
                        <div>
                            <div class="card-facts__label">Postes actifs</div>
                            <div class="card-facts__value font-monospace">{{ $nombrePostesActifs }}</div>
                        </div>
                        <div>
                            <div class="card-facts__label">Client depuis</div>
                            <div class="card-facts__value">{{ $client->date_creation?->format('Y') ?? '—' }}</div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Domaines : Support & contrats, puis Parc informatique --}}
            @foreach ($sectionsDomaines as $idSection => $sectionDomaines)
                @php
                    $domainesSection = $domaines->where('section', $idSection);
                    $renseignes = $domainesSection->where('total', '>', 0)->sortByDesc('total');
                    $vides = $domainesSection->where('total', 0);
                @endphp
                <section class="fiche-sommaire__ancre" id="{{ $idSection }}" aria-labelledby="{{ $idSection }}-titre">
                    <div class="fiche-sommaire__titre">
                        <h2 class="h5 mb-0" id="{{ $idSection }}-titre">{{ $sectionDomaines['titre'] }}</h2>
                        <span class="card-meta">{{ $sectionDomaines['meta'] }}</span>
                    </div>
                    @if ($renseignes->isNotEmpty())
                        <div class="fiche-sommaire__grid">
                            @foreach ($renseignes as $domaine)
                                <div @class(['card card-domain position-relative', 'border-warning' => $domaine['alerte']])>
                                    <div class="card-body">
                                        <div class="d-flex align-items-center gap-2">
                                            <span @class(['card-domain__icon', 'card-domain__icon--alert' => $domaine['alerte']])>
                                                <i class="fa-light fa-{{ $domaine['icone'] }}" aria-hidden="true"></i>
                                            </span>
                                            <a href="{{ $domaine['route'] }}" class="fw-semibold text-decoration-none stretched-link">{{ $domaine['label'] }}</a>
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
                                                    <i class="fa-light fa-eye" aria-hidden="true"></i> Aperçu
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    @if ($vides->isNotEmpty())
                        <ul class="fiche-sommaire__vides">
                            @foreach ($vides as $domaine)
                                <li>
                                    <i class="fa-light fa-{{ $domaine['icone'] }} fa-fw" aria-hidden="true"></i>
                                    <span>{{ $domaine['label'] }} : aucun</span>
                                    <a href="{{ $domaine['route'] }}">+ ajouter</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach

            <livewire:client-domain-drawer :client="$client" />

            {{-- Historique --}}
            <section class="fiche-sommaire__ancre" id="historique" aria-labelledby="historique-titre">
                <div class="card">
                    <div class="card-header card-section-header">
                        <h2 class="card-title h5 mb-0" id="historique-titre">Historique récent</h2>
                        <span class="card-meta">Derniers événements du dossier</span>
                    </div>
                    @if ($historiqueRecent->isNotEmpty())
                        <ul class="list-group list-group-flush">
                            @foreach ($historiqueRecent as $evenement)
                                <li class="list-group-item d-flex align-items-center gap-3">
                                    <span class="text-body-secondary font-monospace small text-nowrap">{{ $evenement['date']?->format('d/m/Y') }}</span>
                                    <a href="{{ $evenement['route'] }}" class="text-decoration-none">{{ $evenement['label'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="card-body text-body-secondary">Aucun événement récent pour ce client.</div>
                    @endif
                </div>
            </section>

            {{-- Formulaire : trois sections ancrées, un seul enregistrement --}}
            <form action="#" method="POST" accept-charset="UTF-8" novalidate class="fiche-sommaire__form">
                @include('admin.maquettes.fiche-client.sommaire.formulaire')

                <div class="form-savebar mt-3">
                    <div class="btn-group me-auto" role="group">
                        <x-btn-save />
                        <x-btn-back-list :url="route('admin.clients.list', session('clients-qs', []))" />
                    </div>
                    <div class="small text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
                </div>
            </form>
        </div>
    </div>

    @include('admin.maquettes.fiche-client.partials.switcher')
@endsection

@push('onload')
    // Sommaire : met en évidence la section en cours de lecture (aria-current)
    (function () {
        var liens = Array.prototype.slice.call(document.querySelectorAll('[data-fiche-sommaire-lien]'));
        var sections = liens.map(function (lien) {
            return document.getElementById(lien.getAttribute('data-fiche-sommaire-lien'));
        });
        var courant = null;
        var attente = false;

        function activer(id) {
            if (id === courant) { return; }
            courant = id;
            liens.forEach(function (lien) {
                if (lien.getAttribute('data-fiche-sommaire-lien') === id) {
                    lien.setAttribute('aria-current', 'location');
                    // Garde la pastille visible dans la barre horizontale mobile
                    var liste = lien.closest('.fiche-sommaire__list');
                    if (liste && liste.scrollWidth > liste.clientWidth) {
                        liste.scrollLeft = lien.offsetLeft - liste.clientWidth / 2 + lien.offsetWidth / 2;
                    }
                } else {
                    lien.removeAttribute('aria-current');
                }
            });
        }

        function calculer() {
            attente = false;
            var seuil = window.innerHeight * 0.3;
            var trouve = sections[0];
            sections.forEach(function (section) {
                if (section && section.getBoundingClientRect().top <= seuil) { trouve = section; }
            });
            if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4) {
                trouve = sections[sections.length - 1];
            }
            activer(trouve.id);
        }

        function planifier() {
            if (!attente) { attente = true; window.requestAnimationFrame(calculer); }
        }

        window.addEventListener('scroll', planifier, { passive: true });
        window.addEventListener('resize', planifier);
        calculer();
    })();
@endpush
