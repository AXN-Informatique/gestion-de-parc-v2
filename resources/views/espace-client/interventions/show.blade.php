{{--
    Détail d'un compte-rendu d'intervention, côté portail client — **lecture
    seule**. Il n'y a pas d'écran équivalent côté AXN (le back-office ouvre
    directement le formulaire de modification) : cette vue est propre au portail,
    où le compte-rendu est un document reçu, pas un document saisi.

    Champs volontairement absents, tous réservés à AXN et jamais transmis par
    InterventionsController::show() :
     - `commentaire_interne` (note interne) ;
     - `contrat_maintenance_id` / `hors_decompte_contrat_maintenance` (décompte
       du contrat de maintenance, domaine AXN) ;
     - `date_envoi_mail` / `destinataires_mail` (traçabilité d'envoi AXN).

    Les intervenants et le temps passé, eux, figurent déjà sur la fiche
    d'intervention que le legacy transmettait au client : ils sont repris ici.

    Variables attendues : `$demande`, `$intervention`, `$fichiers`.
--}}
@extends('layouts.espace-client', [
    'title' => 'Compte-rendu d’intervention n° '.$intervention->numero_sequence,
    'titlePage' => 'Compte-rendu d’intervention n° '.$intervention->numero_sequence,
    'titlePageComplement' => 'Demande n° '.$demande->numero_ticket_client.($demande->titre ? ' — '.e($demande->titre) : ''),
])

@section('context-zone')
    <div class="btn-group" role="group">
        <a href="{!! route('espace-client.demandes-interventions.interventions.fiche', [$demande, $intervention]) !!}"
            target="_blank" rel="noopener" class="btn btn-outline-secondary">
            <i class="fa-light fa-print"></i> Imprimer
        </a>
        <a href="{!! route('espace-client.demandes-interventions.interventions.fiche.pdf', [$demande, $intervention]) !!}"
            target="_blank" rel="noopener" class="btn btn-outline-secondary">
            <i class="fa-light fa-file-pdf"></i> PDF
        </a>
        <x-btn-back-list
            :url="route('espace-client.demandes-interventions.interventions.list', $demande)"
            text="Retour aux comptes-rendus" />
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h2 class="card-title h5 mb-0">Intervention</h2>
        </div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Réalisée le</dt>
                <dd class="col-sm-9">{{ $intervention->date_realisation?->format('d/m/Y') ?: '—' }}</dd>

                <dt class="col-sm-3">Sujet</dt>
                <dd class="col-sm-9">{{ $intervention->sujet ?: '—' }}</dd>

                <dt class="col-sm-3">Objet de compte-rendu</dt>
                <dd class="col-sm-9">{{ $intervention->objetCompteRendu?->libelle ?: '—' }}</dd>

                <dt class="col-sm-3">Nature</dt>
                <dd class="col-sm-9">
                    @php
                        $natures = collect([
                            'Installation' => $intervention->est_installation,
                            'Maintenance' => $intervention->est_maintenance,
                            'Formation' => $intervention->est_formation,
                        ])->filter()->keys();
                    @endphp
                    {{ $natures->isNotEmpty() ? $natures->implode(', ') : '—' }}
                </dd>

                <dt class="col-sm-3">Logiciel concerné</dt>
                <dd class="col-sm-9">{{ $intervention->clientLogiciel?->logiciel?->nom ?: '—' }}</dd>

                <dt class="col-sm-3">Site</dt>
                <dd class="col-sm-9">{{ $intervention->site?->nom ?: '—' }}</dd>

                <dt class="col-sm-3">Pièces vendues</dt>
                <dd class="col-sm-9">{{ $intervention->pieces_vendues ?: '—' }}</dd>
            </dl>
        </div><!-- .card-body -->
    </div><!-- .card -->

    <div class="card mt-3">
        <div class="card-header">
            <h2 class="card-title h5 mb-0">Compte-rendu</h2>
        </div>
        <div class="card-body">
            @if ($intervention->compte_rendu)
                <p class="mb-0" style="white-space: pre-line;">{{ $intervention->compte_rendu }}</p>
            @else
                <p class="text-body-secondary mb-0">Aucun compte-rendu rédigé.</p>
            @endif
        </div><!-- .card-body -->
    </div><!-- .card -->

    <div class="card mt-3">
        <div class="card-header">
            <h2 class="card-title h5 mb-0">
                <i class="fa-light fa-user-gear"></i> Intervenants et temps passé
            </h2>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table bg-white border mb-0">
                    <thead>
                        <tr class="text-nowrap">
                            <th scope="col">Intervenant</th>
                            <th scope="col">Temps</th>
                        </tr>
                    </thead>
                    <tbody class="align-middle">
                        @forelse ($intervention->intervenants as $ligne)
                            <tr>
                                <td>{{ $ligne->intervenant?->name ?: 'Intervenant non repris' }}</td>
                                <td class="text-nowrap">{{ duree_heures_minutes($ligne->dureeMinutes()) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="text-center text-body-secondary">
                                    Aucun temps saisi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th scope="row">Temps de trajet</th>
                            <td class="text-nowrap">
                                {{ duree_heures_minutes($intervention->duree_trajet_minutes) }}
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Temps total</th>
                            <td class="text-nowrap fw-bold">
                                {{ duree_heures_minutes($intervention->dureeTotaleMinutes()) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div><!-- .table-responsive -->
        </div><!-- .card-body -->
    </div><!-- .card -->

    {{-- Fichiers joints du compte-rendu : téléchargement seul. Le client ne
         dépose rien sur un document produit par AXN (InterventionPolicy répond
         `false` à `create`/`update`, et il n'existe qu'une route `download`). --}}
    <div class="card mt-3">
        <div class="card-header">
            <h2 class="card-title h5 mb-0">
                <i class="fa-light fa-paperclip"></i> Fichiers joints
                <span class="badge text-bg-secondary">{{ $fichiers->count() }}</span>
            </h2>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover bg-white border mb-0">
                    <thead>
                        <tr class="text-nowrap">
                            <th scope="col">Titre</th>
                            <th scope="col">Fichier</th>
                            <th scope="col">Taille</th>
                            <th scope="col">Ajouté le</th>
                            <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="align-middle">
                        @forelse ($fichiers as $fichier)
                            <tr>
                                <td>{{ $fichier->getCustomProperty('titre') ?: '—' }}</td>
                                <td>
                                    <a href="{!! route('espace-client.demandes-interventions.interventions.fichiers.download', [$demande, $intervention, $fichier]) !!}">
                                        {{ $fichier->file_name }}
                                    </a>
                                </td>
                                <td class="text-nowrap">{{ $fichier->human_readable_size }}</td>
                                <td class="text-nowrap">{{ $fichier->created_at?->format('d/m/Y') ?: '—' }}</td>
                                <td class="text-end">
                                    <a href="{!! route('espace-client.demandes-interventions.interventions.fichiers.download', [$demande, $intervention, $fichier]) !!}"
                                        class="btn btn-sm btn-outline-secondary" title="Télécharger">
                                        <i class="fa-light fa-download"></i>
                                        <span class="visually-hidden">Télécharger</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-body-secondary">
                                    Aucun fichier joint à ce compte-rendu.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div><!-- .table-responsive -->
        </div><!-- .card-body -->
    </div><!-- .card -->
@endsection
