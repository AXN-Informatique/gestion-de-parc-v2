@extends('layouts.admin-maquette', [
    'title' => 'Modifier un client',
    'titlePage' => 'Modifier un client',
    'titlePageComplement' => e($client->raison_sociale),
    'breadcrumbs' => false,
])

@php
    // Compteurs des domaines : seul « Demandes d’intervention » vient de la base
    // (withCount du contrôleur). Les autres valeurs sont de démonstration et
    // portent le badge « Démo » sur leur carte.
    $domaines = collect([
        ['label' => 'Services internes', 'icone' => 'sitemap', 'route' => route('admin.clients.services.list', $client), 'total' => 4, 'detail' => '3 actif(s)', 'section' => 'parc'],
        ['label' => 'Sites', 'icone' => 'location-dot', 'route' => route('admin.clients.sites.list', $client), 'total' => 3, 'detail' => '3 actif(s)', 'section' => 'parc'],
        ['label' => 'Annuaire des utilisateurs', 'icone' => 'address-book', 'route' => route('admin.clients.utilisateurs.list', $client), 'total' => 18, 'detail' => null, 'section' => 'support'],
        ['label' => 'Postes', 'icone' => 'desktop', 'cle' => 'postes', 'route' => route('admin.clients.postes.list', $client), 'total' => 42, 'detail' => '38 actif(s)', 'tiroir' => true, 'section' => 'parc'],
        ['label' => 'Imprimantes', 'icone' => 'print', 'cle' => 'imprimantes', 'route' => route('admin.clients.imprimantes.list', $client), 'total' => 6, 'detail' => '5 active(s)', 'tiroir' => true, 'section' => 'parc'],
        ['label' => 'Logiciels', 'icone' => 'compact-disc', 'route' => route('admin.clients.logiciels.list', $client), 'total' => 9, 'detail' => '9 active(s)', 'section' => 'parc'],
        ['label' => 'Éléments réseau', 'icone' => 'network-wired', 'route' => route('admin.clients.elements-reseau.list', $client), 'total' => 5, 'detail' => '4 actif(s)', 'section' => 'parc'],
        ['label' => 'Éléments télécom', 'icone' => 'phone-office', 'route' => route('admin.clients.elements-telecom.list', $client), 'total' => 2, 'detail' => '2 actif(s)', 'section' => 'parc'],
        ['label' => 'Procédures', 'icone' => 'book', 'route' => route('admin.clients.procedures.list', $client), 'total' => 0, 'detail' => null, 'section' => 'parc'],
        ['label' => 'Demandes d’intervention', 'icone' => 'clipboard-list-check', 'route' => route('admin.clients.demandes-interventions.list', $client), 'total' => $client->demandes_interventions_count, 'detail' => '2 sans état', 'alerte' => true, 'section' => 'support'],
        ['label' => 'Contrats de maintenance', 'icone' => 'file-contract', 'route' => route('admin.clients.contrats-maintenance.list', $client), 'total' => 1, 'detail' => '1 en cours', 'section' => 'support'],
        ['label' => 'Objets de compte-rendu', 'icone' => 'tags', 'route' => route('admin.clients.objets-compte-rendu.list', $client), 'total' => 0, 'detail' => null, 'section' => 'support'],
    ])->map(fn (array $domaine): array => $domaine + [
        'alerte' => false,
        'tiroir' => false,
        'cle' => null,
        // Le total « Demandes d’intervention » est réel, son détail ne l’est pas : badge sur toutes les cartes
        'demo' => true,
    ]);

    $domainesRenseignes = $domaines->where('total', '>', 0);
    $domainesVides = $domaines->where('total', 0);
    $sections = [
        'Support & contrats' => $domainesRenseignes->where('section', 'support')->sortByDesc('total'),
        'Parc informatique' => $domainesRenseignes->where('section', 'parc')->sortByDesc('total'),
    ];

    $initiales = collect(preg_split('/\s+/', trim((string) $client->raison_sociale)))
        ->filter()
        ->take(2)
        ->map(fn (string $mot): string => mb_strtoupper(mb_substr($mot, 0, 1)))
        ->implode('');

    // Historique et intervenants : listes de démonstration (absentes du contrôleur)
    $historiqueDemo = [
        ['date' => '14/10/2026', 'label' => 'Demande d’intervention ouverte : poste bloqué au démarrage', 'route' => route('admin.clients.demandes-interventions.list', $client)],
        ['date' => '08/10/2026', 'label' => 'Compte-rendu ajouté à une demande d’intervention', 'route' => route('admin.clients.demandes-interventions.list', $client)],
        ['date' => '29/09/2026', 'label' => 'Contrat de maintenance renouvelé', 'route' => route('admin.clients.contrats-maintenance.list', $client)],
        ['date' => '17/09/2026', 'label' => 'Poste ajouté au parc', 'route' => route('admin.clients.postes.list', $client)],
    ];
    $intervenantsDemo = [1 => 'Intervenant A', 2 => 'Intervenant B'];
@endphp

@section('content')
    <div class="row g-3">
        {{-- Colonne gauche : identité collée sous le topnav --}}
        <div class="col-lg-4">
            <div class="sticky-identity">
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3">
                            <div class="client-avatar" aria-hidden="true">{{ $initiales }}</div>
                            <div class="min-w-0">
                                <div class="fs-5 fw-semibold client-name text-break">{{ $client->raison_sociale }}</div>
                                <span @class(['status-dot', 'status-dot--success' => $client->actif])>
                                    {{ $client->actif ? 'Client actif' : 'Archivé' }}
                                </span>
                            </div>
                        </div>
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
                    </div>
                    <div class="card-facts">
                        <div>
                            <div class="card-facts__label">Demandes</div>
                            <div class="card-facts__value font-monospace">{{ $client->demandes_interventions_count }}</div>
                        </div>
                        <div>
                            <div class="card-facts__label">Client depuis</div>
                            <div class="card-facts__value">{{ $client->date_creation?->format('Y') ?? '—' }}</div>
                        </div>
                        <div>
                            <div class="card-facts__label">Identifiant</div>
                            <div class="card-facts__value font-monospace text-break">{{ $client->identifiant_connexion ?: '—' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Colonne droite : onglets --}}
        <div class="col-lg-8">
            <ul class="nav nav-tabs mb-3" role="tablist">
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link active" id="onglet-vue-tab" data-bs-toggle="tab"
                        data-bs-target="#onglet-vue" role="tab" aria-controls="onglet-vue" aria-selected="true">
                        Vue d’ensemble
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link" id="onglet-fiche-tab" data-bs-toggle="tab"
                        data-bs-target="#onglet-fiche" role="tab" aria-controls="onglet-fiche" aria-selected="false">
                        Fiche et accès
                    </button>
                </li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="onglet-vue" role="tabpanel" aria-labelledby="onglet-vue-tab" tabindex="0">
    {{-- Domaines : deux sections, les demandes et contrats remontent avant le parc --}}
    @foreach ($sections as $titreSection => $domainesSection)
        @continue($domainesSection->isEmpty())
        <div class="text-uppercase text-body-secondary small fw-semibold mb-2 mt-3">{{ $titreSection }}</div>
        <div class="row g-3 mb-3">
            @foreach ($domainesSection as $domaine)
                <div class="col-md-6 col-xl-4">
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
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                @if ($domaine['detail'])
                                    @if ($domaine['alerte'])
                                        <span class="status-dot status-dot--warning">{{ $domaine['detail'] }}</span>
                                    @else
                                        <span class="card-domain__detail">{{ $domaine['detail'] }}</span>
                                    @endif
                                @endif
                                @if ($domaine['demo'])
                                    <span class="badge-demo">Démo</span>
                                @endif
                            </div>
                            @if ($domaine['tiroir'])
                                <div class="mt-auto pt-1">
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

    {{-- Historique récent --}}
    <div class="card mb-3">
        <div class="card-header card-section-header">
            <h2 class="card-title h5 mb-0">Historique récent</h2>
            <span class="badge-demo">Démo</span>
        </div>
        <ul class="list-group list-group-flush">
            @foreach ($historiqueDemo as $evenement)
                <li class="list-group-item d-flex align-items-center gap-3">
                    <span class="text-body-secondary font-monospace small text-nowrap">{{ $evenement['date'] }}</span>
                    <a href="{{ $evenement['route'] }}" class="text-decoration-none">{{ $evenement['label'] }}</a>
                </li>
            @endforeach
        </ul>
    </div>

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
                            <i class="fa-light fa-fw fa-{{ $domaine['icone'] }}"></i>
                            <span class="flex-shrink-0">{{ $domaine['label'] }}</span>
                            <span class="fst-italic">aucun</span>
                            <a href="{{ $domaine['route'] }}" class="ms-auto">+ ajouter</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif
                </div>

                <div class="tab-pane fade" id="onglet-fiche" role="tabpanel" aria-labelledby="onglet-fiche-tab" tabindex="0">
                    {{-- Formulaire : sections titrées. Démonstration : la soumission ne modifie rien. --}}
                    <form action="#" novalidate>
        <div class="card mb-3">
            <div class="card-header card-section-header">
                <h2 class="card-title h5 mb-0">Coordonnées</h2>
                <span class="card-meta">Identité et moyens de contact du client</span>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="raison_sociale" class="form-label">Raison sociale <x-required-field-marker /></label>
                            <input type="text" name="raison_sociale" id="raison_sociale" maxlength="100"
                                value="{{ old('raison_sociale', $client->raison_sociale) }}" class="form-control" required />
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="code_prospect" class="form-label">Code prospect</label>
                            <input type="text" name="code_prospect" id="code_prospect" maxlength="255"
                                value="{{ old('code_prospect', $client->code_prospect) }}" class="form-control" />
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="adresse" class="form-label">Adresse</label>
                            <input type="text" name="adresse" id="adresse" maxlength="100"
                                value="{{ old('adresse', $client->adresse) }}" class="form-control" />
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="mb-3">
                            <label for="code_postal" class="form-label">Code postal</label>
                            <input type="text" name="code_postal" id="code_postal" maxlength="5"
                                value="{{ old('code_postal', $client->code_postal) }}" class="form-control" />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="ville" class="form-label">Ville</label>
                            <input type="text" name="ville" id="ville" maxlength="100"
                                value="{{ old('ville', $client->ville) }}" class="form-control" />
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="telephone" class="form-label">Téléphone</label>
                            <input type="text" name="telephone" id="telephone" maxlength="10"
                                value="{{ old('telephone', $client->telephone) }}" class="form-control" />
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="fax" class="form-label">Fax</label>
                            <input type="text" name="fax" id="fax" maxlength="10"
                                value="{{ old('fax', $client->fax) }}" class="form-control" />
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="site_web" class="form-label">Site internet</label>
                            <input type="text" name="site_web" id="site_web" maxlength="100"
                                value="{{ old('site_web', $client->site_web) }}" class="form-control" />
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="email" class="form-label">E-mail</label>
                            <input type="email" name="email" id="email" maxlength="100"
                                value="{{ old('email', $client->email) }}" class="form-control" />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="email_complementaire" class="form-label">E-mail complémentaire</label>
                            <input type="email" name="email_complementaire" id="email_complementaire" maxlength="255"
                                value="{{ old('email_complementaire', $client->email_complementaire) }}" class="form-control" />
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

        <div class="card mb-3">
            <div class="card-header card-section-header">
                <h2 class="card-title h5 mb-0">Accès extranet</h2>
                <span class="card-meta">Comptes de connexion du client</span>
            </div>
            <div class="card-body">
                <p class="text-body-secondary">
                    L’accès extranet est porté par l’entreprise : un compte « utilisateur » partagé et,
                    en mode « Administrateur + Utilisateur », un second compte « administrateur client ».
                </p>
                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="identifiant_connexion" class="form-label">Identifiant de connexion <x-required-field-marker /></label>
                            <input type="text" name="identifiant_connexion" id="identifiant_connexion" maxlength="20"
                                value="{{ old('identifiant_connexion', $client->identifiant_connexion) }}"
                                class="form-control" autocomplete="off" required />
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
                                    class="form-check-input" @checked(old('est_complexe', $client->est_complexe)) />
                                <label for="est_complexe" class="form-check-label">Administrateur + Utilisateur</label>
                            </div>
                            <div class="form-text">Décoché : « Utilisateur seulement ».</div>
                        </div>
                    </div>
                </div>
                <hr>
                <p class="text-body-secondary">
                    Compte administrateur client — à renseigner uniquement en mode « Administrateur + Utilisateur ».
                </p>
                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="identifiant_connexion_administrateur" class="form-label">Identifiant administrateur</label>
                            <input type="text" name="identifiant_connexion_administrateur" id="identifiant_connexion_administrateur"
                                maxlength="20" value="{{ old('identifiant_connexion_administrateur', $client->identifiant_connexion_administrateur) }}"
                                class="form-control" autocomplete="off" />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="mot_de_passe_administrateur" class="form-label">Mot de passe administrateur</label>
                            <input type="password" name="mot_de_passe_administrateur" id="mot_de_passe_administrateur"
                                maxlength="255" class="form-control" autocomplete="new-password" />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="email_administrateur" class="form-label">E-mail administrateur</label>
                            <input type="email" name="email_administrateur" id="email_administrateur" maxlength="100"
                                value="{{ old('email_administrateur', $client->email_administrateur) }}" class="form-control" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header card-section-header">
                <h2 class="card-title h5 mb-0">Validation de la gestion de parc</h2>
                <span class="card-meta">Intervenant AXN et date de validation</span>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="intervenant_validateur_id" class="form-label">
                                Intervenant AXN validateur <span class="badge-demo ms-1">Démo</span>
                            </label>
                            <select name="intervenant_validateur_id" id="intervenant_validateur_id" class="form-select">
                                <option value="">—</option>
                                @foreach ($intervenantsDemo as $intervenantId => $intervenantNom)
                                    <option value="{{ $intervenantId }}" @selected($client->intervenant_validateur_id == $intervenantId)>
                                        {{ $intervenantNom }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="date_validation" class="form-label">Date de validation</label>
                            <input type="date" name="date_validation" id="date_validation" class="form-control"
                                value="{{ $client->date_validation?->format('Y-m-d') }}" />
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="btn-group" role="group">
                    <x-btn-save />
                    <x-btn-back-list :url="route('admin.clients.list', session('clients-qs', []))" />
                </div>
                <div class="small text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
            </div>
        </div>
    </form>

                </div>
            </div>
        </div>
    </div>
@endsection
