@extends('layouts.admin-maquette', [
    'title' => 'Modifier une demande d’intervention',
    'titlePage' => 'Demande d’intervention n° '.$demande->numero_ticket_client,
    'titlePageComplement' => e($demande->client?->raison_sociale).($demande->titre ? ' — '.e($demande->titre) : ''),
    'breadcrumbs' => false,
])

@php
    // Client de la demande (et non celui du contrôleur, qui peut différer)
    $clientDemande = $demande->client;

    // Listes et lignes de démonstration : absentes du contrôleur, badge « Démo » sur chaque bloc
    $etatsDemo = [1 => 'Nouvelle', 2 => 'En cours', 3 => 'Résolue'];
    $elementsDemo = ['poste' => 'Poste de travail', 'imprimante' => 'Imprimante', 'logiciel' => 'Logiciel'];
    $servicesDemo = [1 => 'Comptabilité', 2 => 'Production'];
    $typeSelectionne = old('elementable_type', $demande->elementable_type) ?? '';
    $interventionsDemo = [
        ['numero' => 1, 'date' => '02/10/2026', 'sujet' => 'Diagnostic initial', 'compte_rendu' => 'Vérification de l’alimentation et de la carte réseau, remplacement du câble.', 'minutes' => 75],
        ['numero' => 2, 'date' => '06/10/2026', 'sujet' => 'Réinstallation du poste', 'compte_rendu' => 'Réinstallation du système et restauration du profil utilisateur.', 'minutes' => 140],
    ];
    $fichiersDemo = [
        ['titre' => 'Capture de l’erreur', 'nom' => 'erreur-demarrage.png', 'taille' => '412 Ko', 'ajoute' => '02/10/2026', 'revise' => '—'],
        ['titre' => 'Bon de commande', 'nom' => 'bon-commande.pdf', 'taille' => '1,2 Mo', 'ajoute' => '06/10/2026', 'revise' => '07/10/2026'],
    ];
@endphp

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.demandes-interventions.create', $clientDemande)"
            title="Ajouter une demande" />
        <a href="{!! route('admin.clients.demandes-interventions.fiche', [$clientDemande, $demande]) !!}" target="_blank"
            rel="noopener" class="btn btn-outline-secondary">
            <i class="fa-light fa-print"></i> Imprimer
        </a>
        <a href="{!! route('admin.clients.demandes-interventions.fiche.pdf', [$clientDemande, $demande]) !!}" target="_blank"
            rel="noopener" class="btn btn-outline-secondary">
            <i class="fa-light fa-file-pdf"></i> PDF
        </a>
        <a href="{!! route('admin.clients.demandes-interventions.envoi-mail', [$clientDemande, $demande]) !!}"
            class="btn btn-outline-secondary">
            <i class="fa-light fa-envelope"></i> Envoyer par e-mail
        </a>
        <a href="{!! route('admin.clients.demandes-interventions.list', $clientDemande) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour à la liste
        </a>
    </div>
@endsection

@section('content')
    {{-- Faits clés : valeurs réelles --}}
    <div class="card mb-3">
        <div class="card-facts">
            <div>
                <div class="card-facts__label">Client</div>
                <div class="card-facts__value">
                    <a href="{{ route('admin.clients.edit', $clientDemande) }}" class="text-decoration-none">
                        {{ $clientDemande?->raison_sociale }}
                    </a>
                </div>
            </div>
            <div>
                <div class="card-facts__label">État</div>
                <div class="card-facts__value">
                    @if ($demande->etat)
                        <span class="status-dot">{{ $demande->etat->libelle }}</span>
                    @else
                        <span class="status-dot status-dot--danger">Sans état</span>
                    @endif
                </div>
            </div>
            <div>
                <div class="card-facts__label">Validation client</div>
                <div class="card-facts__value">
                    @if ($demande->validee_par_administrateur === true)
                        <span class="status-dot status-dot--success">Validée</span>
                    @elseif ($demande->validee_par_administrateur === false)
                        <span class="status-dot status-dot--danger">Refusée</span>
                    @else
                        <span class="status-dot">Non lue</span>
                    @endif
                </div>
            </div>
            <div>
                <div class="card-facts__label">Temps total</div>
                <div class="card-facts__value font-monospace">{{ duree_heures_minutes($demande->duree_totale_minutes) }}</div>
            </div>
        </div>
    </div>

    {{-- Formulaire : colonne principale (saisie) et colonne latérale (validation, enregistrement). Démonstration : la soumission ne modifie rien. --}}
    <form action="#" novalidate>
        <div class="row g-3">
            <div class="col-xl-8">
        <div class="card mb-3">
            <div class="card-header card-section-header">
                <h2 class="card-title h5 mb-0">Identification</h2>
                <span class="card-meta">Titre, dates et niveau de priorité</span>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <div class="mb-3">
                            <label for="titre" class="form-label">Titre</label>
                            <input type="text" name="titre" id="titre" maxlength="205"
                                value="{{ old('titre', $demande->titre) }}" class="form-control" />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label">N° de ticket client</label>
                            <input type="text" class="form-control-plaintext font-monospace"
                                value="{{ $demande->numero_ticket_client ?: 'attribué à l’enregistrement' }}" readonly />
                            <div class="form-text">Numérotation automatique, propre à ce client.</div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="date_demande" class="form-label">
                                Date de demande <x-required-field-marker />
                            </label>
                            <input type="date" name="date_demande" id="date_demande" required
                                value="{{ old('date_demande', $demande->date_demande?->format('Y-m-d')) }}"
                                class="form-control" />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="objet" class="form-label">Niveau du problème</label>
                            <select name="objet" id="objet" class="form-select">
                                <option value="">—</option>
                                @foreach (['Mineur', 'Majeur', 'Bloquant', 'Préventif'] as $niveau)
                                    <option value="{{ $niveau }}" @selected(old('objet', $demande->objet) === $niveau)>{{ $niveau }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="etat_id" class="form-label">État <span class="badge-demo ms-1">Démo</span></label>
                            <select name="etat_id" id="etat_id" class="form-select">
                                <option value="">—</option>
                                @foreach ($etatsDemo as $etatId => $etatLibelle)
                                    <option value="{{ $etatId }}" @selected(old('etat_id', $demande->etat_id) == $etatId)>{{ $etatLibelle }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Piloté par AXN, comme dans l’application d’origine.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header card-section-header">
                <h2 class="card-title h5 mb-0">Matériel et lieu</h2>
                <span class="card-meta">Élément concerné et localisation de l’intervention</span>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="elementable_type" class="form-label">Matériel concerné <span class="badge-demo ms-1">Démo</span></label>
                            <select name="elementable_type" id="elementable_type" class="form-select">
                                <option value="">Parc général (aucun matériel précis)</option>
                                @foreach ($elementsDemo as $type => $libelle)
                                    <option value="{{ $type }}" @selected($typeSelectionne === $type)>{{ $libelle }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="mb-3">
                            <label for="elementable_id" class="form-label">Élément</label>
                            <select name="elementable_id" id="elementable_id" class="form-select" @disabled($typeSelectionne === '')>
                                <option value="">—</option>
                                <option value="1">Élément de démonstration 1</option>
                                <option value="2">Élément de démonstration 2</option>
                            </select>
                            <div class="form-text">La demande porte sur le parc en général tant qu’aucun matériel n’est choisi.</div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="lieu_intervention" class="form-label">Lieu d’intervention</label>
                            <input type="text" name="lieu_intervention" id="lieu_intervention" maxlength="250"
                                value="{{ old('lieu_intervention', $demande->lieu_intervention) }}" class="form-control" />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="site_geographique" class="form-label">Site géographique</label>
                            <input type="text" name="site_geographique" id="site_geographique" maxlength="250"
                                value="{{ old('site_geographique', $demande->site_geographique) }}" class="form-control" />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="numero_affaire" class="form-label">N° d’affaire</label>
                            <input type="text" name="numero_affaire" id="numero_affaire" maxlength="100"
                                value="{{ old('numero_affaire', $demande->numero_affaire) }}" class="form-control" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header card-section-header">
                <h2 class="card-title h5 mb-0">Demandeur</h2>
                <span class="card-meta">Personne à l’origine de la demande</span>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="nom_demandeur" class="form-label">Demandeur</label>
                            <input type="text" name="nom_demandeur" id="nom_demandeur" maxlength="50"
                                value="{{ old('nom_demandeur', $demande->nom_demandeur) }}" class="form-control" />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="demandeur_axn" class="form-label">Demandeur AXN</label>
                            <input type="text" name="demandeur_axn" id="demandeur_axn" maxlength="250"
                                value="{{ old('demandeur_axn', $demande->demandeur_axn) }}" class="form-control" />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="service_id" class="form-label">Service <span class="badge-demo ms-1">Démo</span></label>
                            <select name="service_id" id="service_id" class="form-select">
                                <option value="">—</option>
                                @foreach ($servicesDemo as $serviceId => $serviceNom)
                                    <option value="{{ $serviceId }}" @selected(old('service_id', $demande->service_id) == $serviceId)>{{ $serviceNom }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header card-section-header">
                <h2 class="card-title h5 mb-0">Description</h2>
                <span class="card-meta">Détail de la demande, tel que formulé par le client</span>
            </div>
            <div class="card-body">
                <div class="mb-0">
                    <label for="description" class="visually-hidden">Description</label>
                    <textarea name="description" id="description" rows="6" class="form-control">{{ old('description', $demande->description) }}</textarea>
                </div>
            </div>
        </div>
            </div>
            <div class="col-xl-4">
                <div class="sticky-identity">
        <div class="card mb-3">
            <div class="card-header card-section-header">
                <h2 class="card-title h5 mb-0">Validation client</h2>
                <span class="card-meta">Lecture seule : renseignée depuis l’extranet client</span>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <span class="form-label d-block">Validation</span>
                        @if ($demande->validee_par_administrateur === true)
                            <span class="badge text-bg-success">Validée par l’administrateur client</span>
                        @elseif ($demande->validee_par_administrateur === false)
                            <span class="badge text-bg-danger">Refusée par l’administrateur client</span>
                        @else
                            <span class="badge text-bg-secondary">Non lue</span>
                        @endif
                        <div class="form-text">
                            En lecture seule ici : l’AXN ne modifie jamais cette valeur, comme dans l’application d’origine.
                        </div>
                    </div>
                    <div class="col-md-6">
                        <span class="form-label d-block">Temps total</span>
                        <div class="form-readonly-value font-monospace">{{ duree_heures_minutes($demande->duree_totale_minutes) }}</div>
                        <div class="form-text">Somme des comptes-rendus rattachés, recalculée à chaque enregistrement de l’un d’eux.</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="btn-group" role="group">
                    <x-btn-save />
                    <x-btn-back-list :url="route('admin.clients.demandes-interventions.list', array_merge(['client' => $clientDemande], session('demandes-interventions-qs', [])))" />
                </div>
                <div class="small text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
            </div>
        </div>
                </div>
            </div>
        </div>
    </form>


@endsection
