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
        // Les 12 domaines de la fiche réelle, présentés en tuiles.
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

        // Deux groupes : le support et les contrats d'abord (tuiles plus grandes),
        // puis le parc. Dans chaque groupe, les domaines renseignés sont triés par
        // volume ; les domaines vides suivent en tuiles « ajouter ».
        $groupes = collect([
            'support' => 'Support & contrats',
            'parc' => 'Parc informatique',
        ])->map(fn (string $titre, string $cle): array => [
            'titre' => $titre,
            'cle' => $cle,
            'renseignes' => $domaines->where('section', $cle)->where('total', '>', 0)->sortByDesc('total'),
            'vides' => $domaines->where('section', $cle)->where('total', 0),
        ]);

        $initiales = collect(preg_split('/\s+/', trim((string) $client->raison_sociale)))
            ->filter()
            ->take(2)
            ->map(fn (string $mot): string => mb_strtoupper(mb_substr($mot, 0, 1)))
            ->implode('');

        $siteWebUrl = $client->site_web
            ? (preg_match('#^https?://#i', $client->site_web) ? $client->site_web : 'https://'.$client->site_web)
            : null;
        $telephoneLien = $client->telephone ? preg_replace('/[^0-9+]/', '', $client->telephone) : null;

        // Résumés d'une ligne affichés quand une section de saisie est repliée.
        $adresseResume = collect([$client->adresse, trim($client->code_postal.' '.$client->ville)])->filter()->implode(', ');
        $validateurNom = $client->intervenant_validateur_id ? ($intervenants[$client->intervenant_validateur_id] ?? null) : null;
        $validationResume = $client->date_validation
            ? 'Validé le '.$client->date_validation->format('d/m/Y').($validateurNom ? ' par '.$validateurNom : '')
            : ($validateurNom ? 'Intervenant : '.$validateurNom.', pas de date de validation' : 'Pas encore validé');
    @endphp

    <div class="fiche-hub">
        {{-- Identité compacte et coordonnées cliquables --}}
        <header class="card fiche-hub-identity">
            <div class="fiche-hub-identity__who">
                <div class="client-avatar" aria-hidden="true">{{ $initiales }}</div>
                <div class="fiche-hub-identity__text">
                    <h2 class="fs-4 fw-semibold client-name text-break mb-1">{{ $client->raison_sociale }}</h2>
                    <span @class(['status-dot', 'status-dot--success' => $client->actif])>
                        {{ $client->actif ? 'Client actif' : 'Archivé' }}
                    </span>
                </div>
            </div>
            <ul class="fiche-hub-identity__contacts">
                @if ($client->telephone)
                    <li>
                        <a href="tel:{{ $telephoneLien }}" class="fiche-hub-contact">
                            <i class="fa-light fa-phone fa-fw" aria-hidden="true"></i>
                            <span>{{ $client->telephone }}</span>
                        </a>
                    </li>
                @endif
                @if ($client->email)
                    <li>
                        <a href="mailto:{{ $client->email }}" class="fiche-hub-contact">
                            <i class="fa-light fa-envelope fa-fw" aria-hidden="true"></i>
                            <span>{{ $client->email }}</span>
                        </a>
                    </li>
                @endif
                @if ($siteWebUrl)
                    <li>
                        <a href="{{ $siteWebUrl }}" class="fiche-hub-contact" target="_blank" rel="noopener noreferrer">
                            <i class="fa-light fa-globe fa-fw" aria-hidden="true"></i>
                            <span>{{ $client->site_web }}</span>
                            <span class="visually-hidden">(s’ouvre dans un nouvel onglet)</span>
                        </a>
                    </li>
                @endif
            </ul>
        </header>

        {{-- Hub de domaines --}}
        @foreach ($groupes as $groupe)
            @continue($groupe['renseignes']->isEmpty() && $groupe['vides']->isEmpty())
            <section @class(['fiche-hub-group', 'fiche-hub-group--major' => $groupe['cle'] === 'support']) aria-labelledby="fiche-hub-groupe-{{ $groupe['cle'] }}">
                <h2 class="fiche-hub-group__title" id="fiche-hub-groupe-{{ $groupe['cle'] }}">{{ $groupe['titre'] }}</h2>
                <ul class="fiche-hub-grid">
                    @foreach ($groupe['renseignes'] as $domaine)
                        <li>
                            <div @class(['fiche-hub-tile', 'fiche-hub-tile--alert' => $domaine['alerte']])>
                                <div class="fiche-hub-tile__head">
                                    <span @class(['card-domain__icon', 'card-domain__icon--alert' => $domaine['alerte'], 'fiche-hub-tile__icon'])>
                                        <i class="fa-light fa-{{ $domaine['icone'] }}" aria-hidden="true"></i>
                                    </span>
                                    <a href="{{ $domaine['route'] }}" class="fiche-hub-tile__link stretched-link">{{ $domaine['label'] }}</a>
                                </div>
                                <div class="fiche-hub-tile__count">{{ $domaine['total'] }}</div>
                                @if ($domaine['detail'])
                                    @if ($domaine['alerte'])
                                        <span class="status-dot status-dot--warning">{{ $domaine['detail'] }}</span>
                                    @else
                                        <div class="fiche-hub-tile__detail">{{ $domaine['detail'] }}</div>
                                    @endif
                                @endif
                                @if ($domaine['tiroir'])
                                    <button type="button" class="btn btn-sm btn-outline-secondary fiche-hub-tile__preview"
                                        data-bs-toggle="offcanvas" data-bs-target="#client-domain-drawer"
                                        onclick="Livewire.dispatch('ouvrir-domaine-client', { domaine: '{{ $domaine['cle'] }}' })">
                                        <i class="fa-light fa-eye" aria-hidden="true"></i> Aperçu
                                        <span class="visually-hidden">des {{ mb_strtolower($domaine['label']) }}</span>
                                    </button>
                                @endif
                            </div>
                        </li>
                    @endforeach
                    @foreach ($groupe['vides'] as $domaine)
                        <li>
                            <a href="{{ $domaine['route'] }}" class="fiche-hub-tile fiche-hub-tile--empty">
                                <span class="fiche-hub-tile__empty-label">
                                    <i class="fa-light fa-{{ $domaine['icone'] }}" aria-hidden="true"></i>
                                    {{ $domaine['label'] }}
                                </span>
                                <span class="fiche-hub-tile__empty-action">
                                    <i class="fa-light fa-plus" aria-hidden="true"></i> Ajouter
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        {{-- Historique récent en bandeau --}}
        @if ($historiqueRecent->isNotEmpty())
            <section class="fiche-hub-history" aria-labelledby="fiche-hub-historique">
                <h2 class="fiche-hub-group__title" id="fiche-hub-historique">Historique récent</h2>
                <ol class="fiche-hub-history__list" tabindex="0" aria-labelledby="fiche-hub-historique">
                    @foreach ($historiqueRecent as $evenement)
                        <li class="fiche-hub-history__item">
                            <span class="fiche-hub-history__date">{{ $evenement['date']?->format('d/m/Y') }}</span>
                            <a href="{{ $evenement['route'] }}" class="fiche-hub-history__link">{{ $evenement['label'] }}</a>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        <livewire:client-domain-drawer :client="$client" />

        {{-- Saisie : sections repliées par défaut, une seule form --}}
        <form action="#" method="POST" accept-charset="UTF-8" novalidate class="fiche-hub-form">
            <h2 class="fiche-hub-group__title">Informations du client</h2>

            <div class="card fiche-hub-section">
                <h3 class="fiche-hub-section__heading">
                    <button type="button" class="fiche-hub-toggle" data-bs-toggle="collapse"
                        data-bs-target="#fiche-hub-coordonnees" aria-expanded="false" aria-controls="fiche-hub-coordonnees">
                        <span class="fiche-hub-toggle__text">
                            <span class="fiche-hub-toggle__title">Coordonnées</span>
                            <span class="fiche-hub-toggle__summary">{{ $adresseResume ?: 'Adresse non renseignée' }}</span>
                        </span>
                        <i class="fa-light fa-chevron-down fiche-hub-toggle__chevron" aria-hidden="true"></i>
                    </button>
                </h3>
                <div class="collapse" id="fiche-hub-coordonnees">
                    <div class="card-body fiche-hub-section__body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="raison_sociale" class="form-label">Raison sociale <x-required-field-marker /></label>
                                    <input type="text" name="raison_sociale" id="raison_sociale" maxlength="100"
                                        value="{{ $client->raison_sociale }}" class="form-control" required />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="code_prospect" class="form-label">Code prospect</label>
                                    <input type="text" name="code_prospect" id="code_prospect" maxlength="255"
                                        value="{{ $client->code_prospect }}" class="form-control" />
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="adresse" class="form-label">Adresse</label>
                                    <input type="text" name="adresse" id="adresse" maxlength="100"
                                        value="{{ $client->adresse }}" class="form-control" />
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="mb-3">
                                    <label for="code_postal" class="form-label">Code postal</label>
                                    <input type="text" name="code_postal" id="code_postal" maxlength="5"
                                        value="{{ $client->code_postal }}" class="form-control" />
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="ville" class="form-label">Ville</label>
                                    <input type="text" name="ville" id="ville" maxlength="100"
                                        value="{{ $client->ville }}" class="form-control" />
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="telephone" class="form-label">Téléphone</label>
                                    <input type="text" name="telephone" id="telephone" maxlength="10"
                                        value="{{ $client->telephone }}" class="form-control" />
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="fax" class="form-label">Fax</label>
                                    <input type="text" name="fax" id="fax" maxlength="10"
                                        value="{{ $client->fax }}" class="form-control" />
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="site_web" class="form-label">Site internet</label>
                                    <input type="text" name="site_web" id="site_web" maxlength="100"
                                        value="{{ $client->site_web }}" class="form-control" />
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="email" class="form-label">E-mail</label>
                                    <input type="email" name="email" id="email" maxlength="100"
                                        value="{{ $client->email }}" class="form-control" />
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="email_complementaire" class="form-label">E-mail complémentaire</label>
                                    <input type="email" name="email_complementaire" id="email_complementaire" maxlength="255"
                                        value="{{ $client->email_complementaire }}" class="form-control" />
                                    <div class="form-text">Destinataire supplémentaire des comptes rendus d’intervention.</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="date_creation" class="form-label">Date de création</label>
                                    <input type="text" id="date_creation" class="form-control" readonly disabled
                                        value="{{ $client->date_creation?->format('d/m/Y') }}" />
                                    <div class="form-text">Fixée automatiquement à la création, non modifiable.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card fiche-hub-section">
                <h3 class="fiche-hub-section__heading">
                    <button type="button" class="fiche-hub-toggle" data-bs-toggle="collapse"
                        data-bs-target="#fiche-hub-extranet" aria-expanded="false" aria-controls="fiche-hub-extranet">
                        <span class="fiche-hub-toggle__text">
                            <span class="fiche-hub-toggle__title">Accès extranet</span>
                            <span class="fiche-hub-toggle__summary">
                                {{ $client->identifiant_connexion ? 'Identifiant : '.$client->identifiant_connexion : 'Aucun identifiant' }}
                                · {{ $client->est_complexe ? 'Administrateur + Utilisateur' : 'Utilisateur seulement' }}
                            </span>
                        </span>
                        <i class="fa-light fa-chevron-down fiche-hub-toggle__chevron" aria-hidden="true"></i>
                    </button>
                </h3>
                <div class="collapse" id="fiche-hub-extranet">
                    <div class="card-body fiche-hub-section__body">
                        <p class="text-body-secondary">
                            L’accès extranet est porté par l’entreprise : un compte « utilisateur » partagé et,
                            en mode « Administrateur + Utilisateur », un second compte « administrateur client ».
                        </p>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="identifiant_connexion" class="form-label">Identifiant de connexion <x-required-field-marker /></label>
                                    <input type="text" name="identifiant_connexion" id="identifiant_connexion" maxlength="20"
                                        value="{{ $client->identifiant_connexion }}" class="form-control"
                                        autocomplete="off" required />
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="mot_de_passe" class="form-label">Mot de passe</label>
                                    <input type="password" name="mot_de_passe" id="mot_de_passe" maxlength="255"
                                        class="form-control" autocomplete="new-password" />
                                    <div class="form-text">Laisser vide pour conserver le mot de passe actuel.</div>
                                </div>
                            </div>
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
                            </div>
                        </div>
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
                                        class="form-control" autocomplete="off" />
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="mot_de_passe_administrateur" class="form-label">Mot de passe administrateur</label>
                                    <input type="password" name="mot_de_passe_administrateur" id="mot_de_passe_administrateur"
                                        maxlength="255" class="form-control" autocomplete="new-password" />
                                    <div class="form-text">Laisser vide pour conserver le mot de passe actuel.</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="email_administrateur" class="form-label">E-mail administrateur</label>
                                    <input type="email" name="email_administrateur" id="email_administrateur" maxlength="100"
                                        value="{{ $client->email_administrateur }}" class="form-control" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card fiche-hub-section">
                <h3 class="fiche-hub-section__heading">
                    <button type="button" class="fiche-hub-toggle" data-bs-toggle="collapse"
                        data-bs-target="#fiche-hub-validation" aria-expanded="false" aria-controls="fiche-hub-validation">
                        <span class="fiche-hub-toggle__text">
                            <span class="fiche-hub-toggle__title">Validation de la gestion de parc</span>
                            <span class="fiche-hub-toggle__summary">{{ $validationResume }}</span>
                        </span>
                        <i class="fa-light fa-chevron-down fiche-hub-toggle__chevron" aria-hidden="true"></i>
                    </button>
                </h3>
                <div class="collapse" id="fiche-hub-validation">
                    <div class="card-body fiche-hub-section__body">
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
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="date_validation" class="form-label">Date de validation</label>
                                    <input type="date" name="date_validation" id="date_validation"
                                        value="{{ $client->date_validation?->format('Y-m-d') }}" class="form-control" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Affichée seulement quand au moins une section est ouverte (CSS :has) --}}
            <div class="form-savebar fiche-hub-savebar">
                <div class="btn-group me-auto" role="group">
                    <x-btn-save />
                    <x-btn-back-list :url="route('admin.clients.list', session('clients-qs', []))" />
                </div>
                <div class="small text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
            </div>
        </form>
    </div>

    @include('admin.maquettes.fiche-client.partials.switcher')
@endsection
