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

    {{-- Identité compacte, toujours visible --}}
    <div class="card fiche-onglets__identity mb-3">
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            <div class="client-avatar" aria-hidden="true">{{ $initiales }}</div>
            <div class="client-identity__text me-auto">
                <div class="fs-5 fw-semibold client-name text-break">{{ $client->raison_sociale }}</div>
                <span @class(['status-dot', 'status-dot--success' => $client->actif])>
                    {{ $client->actif ? 'Client actif' : 'Archivé' }}
                </span>
            </div>
            <dl class="fiche-onglets__keys mb-0">
                <div>
                    <dt>Demandes</dt>
                    <dd class="font-monospace">{{ $nombreDemandesInterventions }}</dd>
                </div>
                <div>
                    <dt>Sans état</dt>
                    <dd class="font-monospace">{{ $nombreDemandesInterventionsSansEtat }}</dd>
                </div>
                <div>
                    <dt>Client depuis</dt>
                    <dd>{{ $client->date_creation?->format('Y') ?? '—' }}</dd>
                </div>
            </dl>
        </div>
    </div>

    <div class="card fiche-onglets">
        <div class="card-header fiche-onglets__nav-wrap">
            <ul class="nav nav-tabs fiche-onglets__nav" id="fiche-onglets-nav" role="tablist">
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link active" id="fiche-onglets-tab-ensemble" role="tab"
                        data-bs-toggle="tab" data-bs-target="#fiche-onglets-ensemble"
                        aria-controls="fiche-onglets-ensemble" aria-selected="true">
                        <i class="fa-light fa-grid-2 fa-fw"></i> Vue d’ensemble
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link" id="fiche-onglets-tab-coordonnees" role="tab"
                        data-bs-toggle="tab" data-bs-target="#fiche-onglets-coordonnees"
                        aria-controls="fiche-onglets-coordonnees" aria-selected="false" tabindex="-1">
                        <i class="fa-light fa-address-card fa-fw"></i> Coordonnées
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link" id="fiche-onglets-tab-extranet" role="tab"
                        data-bs-toggle="tab" data-bs-target="#fiche-onglets-extranet"
                        aria-controls="fiche-onglets-extranet" aria-selected="false" tabindex="-1">
                        <i class="fa-light fa-key fa-fw"></i> Accès extranet
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link" id="fiche-onglets-tab-validation" role="tab"
                        data-bs-toggle="tab" data-bs-target="#fiche-onglets-validation"
                        aria-controls="fiche-onglets-validation" aria-selected="false" tabindex="-1">
                        <i class="fa-light fa-badge-check fa-fw"></i> Validation gestion de parc
                    </button>
                </li>
            </ul>
        </div>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="fiche-onglets-ensemble" role="tabpanel"
                aria-labelledby="fiche-onglets-tab-ensemble" tabindex="0">
                <div class="fiche-onglets__body">
                    @foreach ($sections as $titreSection => $domainesSection)
                        @continue($domainesSection->isEmpty())
                        <h2 class="fiche-onglets__title">{{ $titreSection }}</h2>
                        <div class="row g-3 mb-4">
                            @foreach ($domainesSection as $domaine)
                                <div class="col-sm-6 col-xl-4">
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
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endforeach

                    @if ($historiqueRecent->isNotEmpty())
                        <h2 class="fiche-onglets__title">Historique récent</h2>
                        <ul class="list-group list-group-flush fiche-onglets__history mb-4">
                            @foreach ($historiqueRecent as $evenement)
                                <li class="list-group-item d-flex align-items-center gap-3 px-0">
                                    <span class="text-body-secondary font-monospace small text-nowrap">
                                        {{ $evenement['date']?->format('d/m/Y') }}
                                    </span>
                                    <a href="{{ $evenement['route'] }}" class="text-decoration-none">{{ $evenement['label'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($domainesVides->isNotEmpty())
                        <button type="button" class="btn btn-link btn-sm text-body-secondary ps-0 mb-2"
                            data-bs-toggle="collapse" data-bs-target="#fiche-onglets-vides" aria-expanded="false" aria-controls="fiche-onglets-vides">
                            <i class="fa-light fa-chevron-down"></i>
                            Afficher aussi les domaines sans données pour ce client ({{ $domainesVides->count() }})
                        </button>
                        <div class="collapse" id="fiche-onglets-vides">
                            <ul class="list-group list-group-flush">
                                @foreach ($domainesVides as $domaine)
                                    <li class="list-group-item d-flex align-items-center gap-3 px-0 text-body-secondary">
                                        <i class="fa-light fa-{{ $domaine['icone'] }} client-domain-empty__icon"></i>
                                        <span class="flex-shrink-0">{{ $domaine['label'] }}</span>
                                        <span class="fst-italic">aucun</span>
                                        <a href="{{ $domaine['route'] }}" class="ms-auto">+ ajouter</a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <form action="#" method="POST" accept-charset="UTF-8" novalidate class="tab-content fiche-onglets__form">
            <div class="tab-pane fade" id="fiche-onglets-coordonnees" role="tabpanel"
                aria-labelledby="fiche-onglets-tab-coordonnees" tabindex="0">
            <div class="fiche-onglets__section">
                <div class="fiche-onglets__head">
                    <h2 class="card-title h5 mb-0">Coordonnées</h2>
                    <span class="card-meta">Identité et moyens de contact du client</span>
                </div>
                <div class="fiche-onglets__body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="raison_sociale" class="form-label">Raison sociale <x-required-field-marker /></label>
                                <input type="text" name="raison_sociale" id="raison_sociale" maxlength="100"
                                    value="{{ $client->raison_sociale }}"
 class="form-control" required />
                            </div>
                        </div><!-- .col-* -->
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="code_prospect" class="form-label">Code prospect</label>
                                <input type="text" name="code_prospect" id="code_prospect" maxlength="255"
                                    value="{{ $client->code_prospect }}" class="form-control" />
                            </div>
                        </div><!-- .col-* -->
                    </div><!-- .row -->

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="adresse" class="form-label">Adresse</label>
                                <input type="text" name="adresse" id="adresse" maxlength="100"
                                    value="{{ $client->adresse }}" class="form-control" />
                            </div>
                        </div><!-- .col-* -->
                        <div class="col-md-2">
                            <div class="mb-3">
                                <label for="code_postal" class="form-label">Code postal</label>
                                <input type="text" name="code_postal" id="code_postal" maxlength="5"
                                    value="{{ $client->code_postal }}" class="form-control" />
                            </div>
                        </div><!-- .col-* -->
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="ville" class="form-label">Ville</label>
                                <input type="text" name="ville" id="ville" maxlength="100"
                                    value="{{ $client->ville }}" class="form-control" />
                            </div>
                        </div><!-- .col-* -->
                    </div><!-- .row -->

                    <div class="row">
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="telephone" class="form-label">Téléphone</label>
                                <input type="text" name="telephone" id="telephone" maxlength="10"
                                    value="{{ $client->telephone }}" class="form-control" />
                            </div>
                        </div><!-- .col-* -->
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="fax" class="form-label">Fax</label>
                                <input type="text" name="fax" id="fax" maxlength="10"
                                    value="{{ $client->fax }}" class="form-control" />
                            </div>
                        </div><!-- .col-* -->
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="site_web" class="form-label">Site internet</label>
                                <input type="text" name="site_web" id="site_web" maxlength="100"
                                    value="{{ $client->site_web }}" class="form-control" />
                            </div>
                        </div><!-- .col-* -->
                    </div><!-- .row -->

                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="email" class="form-label">E-mail</label>
                                <input type="email" name="email" id="email" maxlength="100"
                                    value="{{ $client->email }}" class="form-control" />
                            </div>
                        </div><!-- .col-* -->
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="email_complementaire" class="form-label">E-mail complémentaire</label>
                                <input type="email" name="email_complementaire" id="email_complementaire" maxlength="255"
                                    value="{{ $client->email_complementaire }}" class="form-control" />
                                <div class="form-text">Destinataire supplémentaire des comptes rendus d’intervention.</div>
                            </div>
                        </div><!-- .col-* -->
                        @if ($client->exists)
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="date_creation" class="form-label">Date de création</label>
                                    <input type="text" id="date_creation" class="form-control" readonly disabled
                                        value="{{ $client->date_creation?->format('d/m/Y') }}" />
                                    <div class="form-text">Fixée automatiquement à la création, non modifiable.</div>
                                </div>
                            </div><!-- .col-* -->
                        @endif
                    </div><!-- .row -->
                </div><!-- .card-body -->
            </div>
            </div>
            <div class="tab-pane fade" id="fiche-onglets-extranet" role="tabpanel"
                aria-labelledby="fiche-onglets-tab-extranet" tabindex="0">
            <div class="fiche-onglets__section">
                <div class="fiche-onglets__head">
                    <h2 class="card-title h5 mb-0">Accès extranet</h2>
                    <span class="card-meta">Comptes de connexion du client</span>
                </div>
                <div class="fiche-onglets__body">
                    <p class="text-body-secondary">
                        L’accès extranet est porté par l’entreprise : un compte « utilisateur » partagé et,
                        en mode « Administrateur + Utilisateur », un second compte « administrateur client ».
                    </p>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="identifiant_connexion" class="form-label">Identifiant de connexion <x-required-field-marker /></label>
                                <input type="text" name="identifiant_connexion" id="identifiant_connexion" maxlength="20"
                                    value="{{ $client->identifiant_connexion }}"
 class="form-control"
                                    autocomplete="off" required />
                            </div>
                        </div><!-- .col-* -->
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="mot_de_passe" class="form-label">
                                    Mot de passe
                                    @unless ($client->exists)
                                        <x-required-field-marker />
                                    @endunless
                                </label>
                                <input type="password" name="mot_de_passe" id="mot_de_passe" maxlength="255"
 class="form-control"
                                    autocomplete="new-password" @required(! $client->exists) />
                                @if ($client->exists)
                                    <div class="form-text">Laisser vide pour conserver le mot de passe actuel.</div>
                                @endif
                            </div>
                        </div><!-- .col-* -->
                        <div class="col-md-4">
                            <div class="mb-3">
                                <span class="form-label d-block">Mode d’utilisation</span>
                                <div class="form-check form-switch">
                                    <input type="checkbox" name="est_complexe" id="est_complexe" value="1"
                                        class="form-check-input" @checked($client->est_complexe) />
                                    <label for="est_complexe" class="form-check-label">Administrateur + Utilisateur</label>
                                </div>
                                <div class="form-text">Décoché : « Utilisateur seulement ».</div>
                            </div>
                        </div><!-- .col-* -->
                    </div><!-- .row -->

                    <hr>

                    <p class="text-body-secondary">
                        Compte administrateur client — à renseigner uniquement en mode
                        « Administrateur + Utilisateur ».
                    </p>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="identifiant_connexion_administrateur" class="form-label">Identifiant administrateur</label>
                                <input type="text" name="identifiant_connexion_administrateur" id="identifiant_connexion_administrateur"
                                    maxlength="20" value="{{ $client->identifiant_connexion_administrateur }}"
 class="form-control"
                                    autocomplete="off" />
                            </div>
                        </div><!-- .col-* -->
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="mot_de_passe_administrateur" class="form-label">Mot de passe administrateur</label>
                                <input type="password" name="mot_de_passe_administrateur" id="mot_de_passe_administrateur"
                                    maxlength="255" class="form-control"
                                    autocomplete="new-password" />
                                @if ($client->exists)
                                    <div class="form-text">Laisser vide pour conserver le mot de passe actuel.</div>
                                @endif
                            </div>
                        </div><!-- .col-* -->
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="email_administrateur" class="form-label">E-mail administrateur</label>
                                <input type="email" name="email_administrateur" id="email_administrateur" maxlength="100"
                                    value="{{ $client->email_administrateur }}" class="form-control" />
                            </div>
                        </div><!-- .col-* -->
                    </div><!-- .row -->
                </div><!-- .card-body -->
            </div>
            </div>
            <div class="tab-pane fade" id="fiche-onglets-validation" role="tabpanel"
                aria-labelledby="fiche-onglets-tab-validation" tabindex="0">
            <div class="fiche-onglets__section">
                <div class="fiche-onglets__head">
                    <h2 class="card-title h5 mb-0">Validation de la gestion de parc</h2>
                    <span class="card-meta">Intervenant AXN et date de validation</span>
                </div>
                <div class="fiche-onglets__body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="intervenant_validateur_id" class="form-label">Intervenant AXN validateur</label>
                                <select name="intervenant_validateur_id" id="intervenant_validateur_id" class="form-select">
                                    <option value="">—</option>
                                    @foreach ($intervenants as $intervenantId => $intervenantNom)
                                        <option value="{{ $intervenantId }}"
                                            @selected($client->intervenant_validateur_id == $intervenantId)>
                                            {{ $intervenantNom }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div><!-- .col-* -->
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="date_validation" class="form-label">Date de validation</label>
                                <input type="date" name="date_validation" id="date_validation"
                                    value="{{ $client->date_validation?->format('Y-m-d') }}" class="form-control" />
                            </div>
                        </div><!-- .col-* -->
                    </div><!-- .row -->
                </div><!-- .card-body -->
            </div>
            </div>

        <div class="form-savebar fiche-onglets__savebar">
            <div class="btn-group me-auto" role="group">
                <x-btn-save />
                <x-btn-back-list :url="route('admin.clients.list', session('clients-qs', []))" />
            </div>
            <div class="small text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
        </div>
        </form>
    </div>

    <livewire:client-domain-drawer :client="$client" />

    <script>
        // Rouvre l'onglet indiqué par le fragment d'URL (ex. #fiche-onglets-extranet)
        document.addEventListener('DOMContentLoaded', function () {
            var cible = document.querySelector('#fiche-onglets-nav [data-bs-target="' + location.hash + '"]');
            if (cible && window.bootstrap) { window.bootstrap.Tab.getOrCreateInstance(cible).show(); }
            document.querySelectorAll('#fiche-onglets-nav [data-bs-toggle="tab"]').forEach(function (b) {
                b.addEventListener('shown.bs.tab', function () {
                    history.replaceState(null, '', b.getAttribute('data-bs-target'));
                });
            });
        });
    </script>

    @include('admin.maquettes.fiche-client.partials.switcher')
@endsection
