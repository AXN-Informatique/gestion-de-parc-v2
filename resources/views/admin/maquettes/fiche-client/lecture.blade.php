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

        $initiales = collect(preg_split('/\s+/', trim((string) $client->raison_sociale)))
            ->filter()
            ->take(2)
            ->map(fn (string $mot): string => mb_strtoupper(mb_substr($mot, 0, 1)))
            ->implode('');

        $domainesRenseignes = $domaines->where('total', '>', 0);
        $domainesVides = $domaines->where('total', 0);

        $sections = [
            'Support & contrats' => $domainesRenseignes->where('section', 'support')->sortByDesc('total'),
            'Parc informatique' => $domainesRenseignes->where('section', 'parc')->sortByDesc('total'),
        ];

        $vide = fn ($valeur): bool => blank($valeur);
    @endphp

    <div class="fiche-lecture">
        {{-- Identité du client et résumé de contact --}}
        <header class="card fiche-lecture-identite">
            <div class="fiche-lecture-identite__corps">
                <div class="client-avatar" aria-hidden="true">{{ $initiales }}</div>
                <div class="client-identity__text">
                    <h2 class="fs-4 fw-semibold client-name text-break mb-1">{{ $client->raison_sociale }}</h2>
                    <div class="d-flex flex-wrap align-items-center gap-x-3 column-gap-3 row-gap-1">
                        <span @class(['status-dot', 'status-dot--success' => $client->actif])>
                            {{ $client->actif ? 'Client actif' : 'Archivé' }}
                        </span>
                        <span class="small text-body-secondary">Client depuis le {{ $client->date_creation?->format('d/m/Y') ?? '—' }}</span>
                    </div>
                </div>
            </div>
            @if ($client->ville || $client->telephone || $client->email)
                <ul class="fiche-lecture-contact list-unstyled small text-body-secondary mb-0">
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
        </header>

        {{-- Domaines et historique --}}
        <div class="fiche-lecture-activite">
            <div class="fiche-lecture-domaines-zone">
                @foreach ($sections as $titreSection => $domainesSection)
                    @continue($domainesSection->isEmpty())
                    <section aria-labelledby="fiche-lecture-section-{{ $loop->index }}">
                        <h2 class="fiche-lecture-titre" id="fiche-lecture-section-{{ $loop->index }}">{{ $titreSection }}</h2>
                        <div class="fiche-lecture-domaines">
                            @foreach ($domainesSection as $domaine)
                                <div @class([
                                    'card card-domain position-relative',
                                    'border-warning' => $domaine['alerte'],
                                ])>
                                    <div class="card-body">
                                        <div class="d-flex align-items-center gap-2">
                                            <span @class(['card-domain__icon', 'card-domain__icon--alert' => $domaine['alerte']])>
                                                <i class="fa-light fa-{{ $domaine['icone'] }}" aria-hidden="true"></i>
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
                                                    <i class="fa-light fa-eye" aria-hidden="true"></i> Aperçu
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach

                @if ($domainesVides->isNotEmpty())
                    <div>
                        <button type="button" class="btn btn-link btn-sm text-body-secondary ps-0 mb-2"
                            data-bs-toggle="collapse" data-bs-target="#fiche-lecture-vides" aria-expanded="false" aria-controls="fiche-lecture-vides">
                            <i class="fa-light fa-chevron-down" aria-hidden="true"></i>
                            Afficher aussi les domaines sans données pour ce client ({{ $domainesVides->count() }})
                        </button>
                        <div class="collapse" id="fiche-lecture-vides">
                            <div class="card">
                                <ul class="list-group list-group-flush">
                                    @foreach ($domainesVides as $domaine)
                                        <li class="list-group-item d-flex align-items-center gap-3 text-body-secondary">
                                            <i class="fa-light fa-{{ $domaine['icone'] }} client-domain-empty__icon" aria-hidden="true"></i>
                                            <span class="flex-shrink-0">{{ $domaine['label'] }}</span>
                                            <span class="fst-italic">aucun</span>
                                            <a href="{{ $domaine['route'] }}" class="ms-auto text-nowrap">+ ajouter</a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            @if ($historiqueRecent->isNotEmpty())
                <section class="fiche-lecture-historique" aria-labelledby="fiche-lecture-historique-titre">
                    <h2 class="fiche-lecture-titre" id="fiche-lecture-historique-titre">Historique récent</h2>
                    <div class="card">
                        <ul class="list-group list-group-flush">
                            @foreach ($historiqueRecent as $evenement)
                                <li class="list-group-item fiche-lecture-evenement">
                                    <span class="text-body-secondary font-monospace small text-nowrap">
                                        {{ $evenement['date']?->format('d/m/Y') }}
                                    </span>
                                    <a href="{{ $evenement['route'] }}" class="text-decoration-none">{{ $evenement['label'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </section>
            @endif
        </div>

        <livewire:client-domain-drawer :client="$client" />

        {{-- Fiche : trois cartes en lecture, chacune éditable sur place --}}
        <section class="fiche-lecture-fiches" aria-labelledby="fiche-lecture-fiche-titre">
            <h2 class="fiche-lecture-titre fiche-lecture-fiches__titre" id="fiche-lecture-fiche-titre">Fiche client</h2>

            {{-- Coordonnées --}}
            <div class="card fiche-lecture-carte fiche-lecture-carte--large" data-fiche-lecture-carte>
                <div class="card-header fiche-lecture-carte__entete">
                    <div>
                        <h3 class="card-title h5 mb-0">Coordonnées</h3>
                        <span class="card-meta">Identité et moyens de contact du client</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse"
                        data-bs-target="#fiche-lecture-coord-vue, #fiche-lecture-coord-edition"
                        aria-expanded="false" aria-controls="fiche-lecture-coord-vue fiche-lecture-coord-edition">
                        <i class="fa-light fa-pen" aria-hidden="true"></i> Modifier
                    </button>
                </div>

                <div class="collapse show" id="fiche-lecture-coord-vue">
                    <div class="card-body">
                        <dl class="fiche-lecture-dl">
                            @foreach ([
                                'Raison sociale' => $client->raison_sociale,
                                'Code prospect' => $client->code_prospect,
                                'Adresse' => $client->adresse,
                                'Code postal' => $client->code_postal,
                                'Ville' => $client->ville,
                                'Téléphone' => $client->telephone,
                                'Fax' => $client->fax,
                                'Site internet' => $client->site_web,
                                'E-mail' => $client->email,
                                'E-mail complémentaire' => $client->email_complementaire,
                                'Date de création' => $client->date_creation?->format('d/m/Y'),
                            ] as $libelle => $valeur)
                                <div>
                                    <dt>{{ $libelle }}</dt>
                                    <dd>@if ($vide($valeur))<span class="fiche-lecture-vide" role="img" aria-label="Non renseigné">—</span>@else{{ $valeur }}@endif</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                </div>

                <div class="collapse" id="fiche-lecture-coord-edition">
                    <form action="#" method="POST" accept-charset="UTF-8" novalidate>
                        <div class="card-body">
                            <div class="fiche-lecture-champs">
                                <div>
                                    <label for="fl_raison_sociale" class="form-label">Raison sociale <x-required-field-marker /></label>
                                    <input type="text" name="raison_sociale" id="fl_raison_sociale" maxlength="100"
                                        value="{{ $client->raison_sociale }}" class="form-control" required />
                                </div>
                                <div>
                                    <label for="fl_code_prospect" class="form-label">Code prospect</label>
                                    <input type="text" name="code_prospect" id="fl_code_prospect" maxlength="255"
                                        value="{{ $client->code_prospect }}" class="form-control" />
                                </div>
                                <div class="fiche-lecture-champs__ligne">
                                    <label for="fl_adresse" class="form-label">Adresse</label>
                                    <input type="text" name="adresse" id="fl_adresse" maxlength="100"
                                        value="{{ $client->adresse }}" class="form-control" />
                                </div>
                                <div>
                                    <label for="fl_code_postal" class="form-label">Code postal</label>
                                    <input type="text" name="code_postal" id="fl_code_postal" maxlength="5"
                                        value="{{ $client->code_postal }}" class="form-control" />
                                </div>
                                <div>
                                    <label for="fl_ville" class="form-label">Ville</label>
                                    <input type="text" name="ville" id="fl_ville" maxlength="100"
                                        value="{{ $client->ville }}" class="form-control" />
                                </div>
                                <div>
                                    <label for="fl_telephone" class="form-label">Téléphone</label>
                                    <input type="text" name="telephone" id="fl_telephone" maxlength="10"
                                        value="{{ $client->telephone }}" class="form-control" />
                                </div>
                                <div>
                                    <label for="fl_fax" class="form-label">Fax</label>
                                    <input type="text" name="fax" id="fl_fax" maxlength="10"
                                        value="{{ $client->fax }}" class="form-control" />
                                </div>
                                <div>
                                    <label for="fl_site_web" class="form-label">Site internet</label>
                                    <input type="text" name="site_web" id="fl_site_web" maxlength="100"
                                        value="{{ $client->site_web }}" class="form-control" />
                                </div>
                                <div>
                                    <label for="fl_email" class="form-label">E-mail</label>
                                    <input type="email" name="email" id="fl_email" maxlength="100"
                                        value="{{ $client->email }}" class="form-control" />
                                </div>
                                <div>
                                    <label for="fl_email_complementaire" class="form-label">E-mail complémentaire</label>
                                    <input type="email" name="email_complementaire" id="fl_email_complementaire" maxlength="255"
                                        value="{{ $client->email_complementaire }}" class="form-control" />
                                    <div class="form-text">Destinataire supplémentaire des comptes rendus d’intervention.</div>
                                </div>
                                <div>
                                    <label for="fl_date_creation" class="form-label">Date de création</label>
                                    <input type="text" id="fl_date_creation" class="form-control" readonly disabled
                                        value="{{ $client->date_creation?->format('d/m/Y') }}" />
                                    <div class="form-text">Fixée automatiquement à la création, non modifiable.</div>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer fiche-lecture-carte__pied">
                            <button type="submit" class="btn btn-primary btn-sm"><i class="fa-light fa-floppy-disk" aria-hidden="true"></i> Enregistrer</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse"
                                data-bs-target="#fiche-lecture-coord-vue, #fiche-lecture-coord-edition"
                                aria-expanded="false" aria-controls="fiche-lecture-coord-vue fiche-lecture-coord-edition">Annuler</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Accès extranet --}}
            <div class="card fiche-lecture-carte" data-fiche-lecture-carte>
                <div class="card-header fiche-lecture-carte__entete">
                    <div>
                        <h3 class="card-title h5 mb-0">Accès extranet</h3>
                        <span class="card-meta">Comptes de connexion du client</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse"
                        data-bs-target="#fiche-lecture-extranet-vue, #fiche-lecture-extranet-edition"
                        aria-expanded="false" aria-controls="fiche-lecture-extranet-vue fiche-lecture-extranet-edition">
                        <i class="fa-light fa-pen" aria-hidden="true"></i> Modifier
                    </button>
                </div>

                <div class="collapse show" id="fiche-lecture-extranet-vue">
                    <div class="card-body">
                        <dl class="fiche-lecture-dl">
                            <div>
                                <dt>Identifiant de connexion</dt>
                                <dd>@if ($vide($client->identifiant_connexion))<span class="fiche-lecture-vide" role="img" aria-label="Non renseigné">—</span>@else{{ $client->identifiant_connexion }}@endif</dd>
                            </div>
                            <div>
                                <dt>Mot de passe</dt>
                                <dd>{{ filled($client->mot_de_passe) ? 'Défini' : 'Non défini' }}</dd>
                            </div>
                            <div>
                                <dt>Mode d’utilisation</dt>
                                <dd>{{ $client->est_complexe ? 'Administrateur + Utilisateur' : 'Utilisateur seulement' }}</dd>
                            </div>
                            <div>
                                <dt>Identifiant administrateur</dt>
                                <dd>@if ($vide($client->identifiant_connexion_administrateur))<span class="fiche-lecture-vide" role="img" aria-label="Non renseigné">—</span>@else{{ $client->identifiant_connexion_administrateur }}@endif</dd>
                            </div>
                            <div>
                                <dt>Mot de passe administrateur</dt>
                                <dd>{{ filled($client->mot_de_passe_administrateur) ? 'Défini' : 'Non défini' }}</dd>
                            </div>
                            <div>
                                <dt>E-mail administrateur</dt>
                                <dd>@if ($vide($client->email_administrateur))<span class="fiche-lecture-vide" role="img" aria-label="Non renseigné">—</span>@else{{ $client->email_administrateur }}@endif</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div class="collapse" id="fiche-lecture-extranet-edition">
                    <form action="#" method="POST" accept-charset="UTF-8" novalidate>
                        <div class="card-body">
                            <p class="text-body-secondary small">
                                L’accès extranet est porté par l’entreprise : un compte « utilisateur » partagé et,
                                en mode « Administrateur + Utilisateur », un second compte « administrateur client ».
                            </p>
                            <div class="fiche-lecture-champs">
                                <div>
                                    <label for="fl_identifiant_connexion" class="form-label">Identifiant de connexion <x-required-field-marker /></label>
                                    <input type="text" name="identifiant_connexion" id="fl_identifiant_connexion" maxlength="20"
                                        value="{{ $client->identifiant_connexion }}" class="form-control" autocomplete="off" required />
                                </div>
                                <div>
                                    <label for="fl_mot_de_passe" class="form-label">Mot de passe</label>
                                    <input type="password" name="mot_de_passe" id="fl_mot_de_passe" maxlength="255"
                                        class="form-control" autocomplete="new-password" />
                                    <div class="form-text">Laisser vide pour conserver le mot de passe actuel.</div>
                                </div>
                                <div>
                                    <span class="form-label d-block">Mode d’utilisation</span>
                                    <div class="form-check form-switch">
                                        <input type="checkbox" name="est_complexe" id="fl_est_complexe" value="1"
                                            class="form-check-input" @checked($client->est_complexe) />
                                        <label for="fl_est_complexe" class="form-check-label">Administrateur + Utilisateur</label>
                                    </div>
                                    <div class="form-text">Décoché : « Utilisateur seulement ».</div>
                                </div>
                            </div>
                            <hr>
                            <p class="text-body-secondary small">
                                Compte administrateur client : à renseigner uniquement en mode
                                « Administrateur + Utilisateur ».
                            </p>
                            <div class="fiche-lecture-champs">
                                <div>
                                    <label for="fl_identifiant_connexion_administrateur" class="form-label">Identifiant administrateur</label>
                                    <input type="text" name="identifiant_connexion_administrateur" id="fl_identifiant_connexion_administrateur"
                                        maxlength="20" value="{{ $client->identifiant_connexion_administrateur }}" class="form-control" autocomplete="off" />
                                </div>
                                <div>
                                    <label for="fl_mot_de_passe_administrateur" class="form-label">Mot de passe administrateur</label>
                                    <input type="password" name="mot_de_passe_administrateur" id="fl_mot_de_passe_administrateur"
                                        maxlength="255" class="form-control" autocomplete="new-password" />
                                    <div class="form-text">Laisser vide pour conserver le mot de passe actuel.</div>
                                </div>
                                <div>
                                    <label for="fl_email_administrateur" class="form-label">E-mail administrateur</label>
                                    <input type="email" name="email_administrateur" id="fl_email_administrateur" maxlength="100"
                                        value="{{ $client->email_administrateur }}" class="form-control" />
                                </div>
                            </div>
                        </div>
                        <div class="card-footer fiche-lecture-carte__pied">
                            <button type="submit" class="btn btn-primary btn-sm"><i class="fa-light fa-floppy-disk" aria-hidden="true"></i> Enregistrer</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse"
                                data-bs-target="#fiche-lecture-extranet-vue, #fiche-lecture-extranet-edition"
                                aria-expanded="false" aria-controls="fiche-lecture-extranet-vue fiche-lecture-extranet-edition">Annuler</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Validation de la gestion de parc --}}
            <div class="card fiche-lecture-carte" data-fiche-lecture-carte>
                <div class="card-header fiche-lecture-carte__entete">
                    <div>
                        <h3 class="card-title h5 mb-0">Validation de la gestion de parc</h3>
                        <span class="card-meta">Intervenant AXN et date de validation</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse"
                        data-bs-target="#fiche-lecture-validation-vue, #fiche-lecture-validation-edition"
                        aria-expanded="false" aria-controls="fiche-lecture-validation-vue fiche-lecture-validation-edition">
                        <i class="fa-light fa-pen" aria-hidden="true"></i> Modifier
                    </button>
                </div>

                <div class="collapse show" id="fiche-lecture-validation-vue">
                    <div class="card-body">
                        <dl class="fiche-lecture-dl">
                            <div>
                                <dt>Intervenant AXN validateur</dt>
                                <dd>@if ($vide($client->intervenant_validateur_id) || ! isset($intervenants[$client->intervenant_validateur_id]))<span class="fiche-lecture-vide" role="img" aria-label="Non renseigné">—</span>@else{{ $intervenants[$client->intervenant_validateur_id] }}@endif</dd>
                            </div>
                            <div>
                                <dt>Date de validation</dt>
                                <dd>@if ($vide($client->date_validation))<span class="fiche-lecture-vide" role="img" aria-label="Non renseigné">—</span>@else{{ $client->date_validation->format('d/m/Y') }}@endif</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div class="collapse" id="fiche-lecture-validation-edition">
                    <form action="#" method="POST" accept-charset="UTF-8" novalidate>
                        <div class="card-body">
                            <div class="fiche-lecture-champs">
                                <div>
                                    <label for="fl_intervenant_validateur_id" class="form-label">Intervenant AXN validateur</label>
                                    <select name="intervenant_validateur_id" id="fl_intervenant_validateur_id" class="form-select">
                                        <option value="">—</option>
                                        @foreach ($intervenants as $intervenantId => $intervenantNom)
                                            <option value="{{ $intervenantId }}"
                                                @selected($client->intervenant_validateur_id == $intervenantId)>
                                                {{ $intervenantNom }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="fl_date_validation" class="form-label">Date de validation</label>
                                    <input type="date" name="date_validation" id="fl_date_validation"
                                        value="{{ $client->date_validation?->format('Y-m-d') }}" class="form-control" />
                                </div>
                            </div>
                        </div>
                        <div class="card-footer fiche-lecture-carte__pied">
                            <button type="submit" class="btn btn-primary btn-sm"><i class="fa-light fa-floppy-disk" aria-hidden="true"></i> Enregistrer</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse"
                                data-bs-target="#fiche-lecture-validation-vue, #fiche-lecture-validation-edition"
                                aria-expanded="false" aria-controls="fiche-lecture-validation-vue fiche-lecture-validation-edition">Annuler</button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </div>

    @include('admin.maquettes.fiche-client.partials.switcher')
@endsection

@push('onload')
    // Cartes « fiche » : aria-expanded du bouton Modifier et d'Annuler suit l'état réel du volet d'édition
    (function () {
        document.querySelectorAll('[data-fiche-lecture-carte]').forEach(function (carte) {
            var edition = carte.querySelector('[id$="-edition"]');
            function synchroniser() {
                var ouvert = edition.classList.contains('show');
                carte.querySelectorAll('[data-bs-toggle="collapse"]').forEach(function (declencheur) {
                    declencheur.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
                });
            }
            carte.addEventListener('show.bs.collapse', function (evenement) {
                if (evenement.target === edition) {
                    carte.querySelectorAll('[data-bs-toggle="collapse"]').forEach(function (declencheur) {
                        declencheur.setAttribute('aria-expanded', 'true');
                    });
                }
            });
            carte.addEventListener('shown.bs.collapse', synchroniser);
            carte.addEventListener('hidden.bs.collapse', synchroniser);
        });
    })();
@endpush
