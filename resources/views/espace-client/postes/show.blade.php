{{--
    Fiche d'un poste du client connecté (legacy `clt_poste_frm.php` vu depuis un
    compte client), **en consultation**.

    Un seul champ est saisissable, et seulement par un administrateur client :
    « Détails / Chronologie » (`notes`). Tous les autres champs de la fiche legacy
    (nom, modèle, site, service, n° de série, mot de passe BIOS, date d'achat,
    garantie, matériel, OS, indicateur actif) sont en lecture seule pour tout
    profil client — ils ne sont pas rendus `disabled`, ils ne sont tout simplement
    pas des champs de formulaire, et PosteNotesRequest ne les accepterait pas
    davantage sur un POST forgé.

    Le mot de passe BIOS n'est affiché nulle part : c'est une donnée
    d'exploitation AXN (le modèle le place déjà dans `$hidden`).

    Les composants rattachés (utilisateurs, écrans, cartes, périphériques,
    imprimantes, logiciels, configurations réseau) sont listés en lecture seule :
    le legacy ne proposait leurs icônes de modification qu'aux intervenants AXN.

    Variables attendues : `$client`, `$poste`, `$protocoles`, `$peutModifierNotes`,
    `$demandesInterventions`.
--}}
@extends('layouts.espace-client', [
    'title' => 'Poste '.($poste->nom ?: '#'.$poste->id),
    'titlePage' => $poste->nom ?: 'Poste sans nom',
    'titlePageComplement' => $poste->modelePoste ? e($poste->modelePoste->libelleComplet()) : null,
])

@section('context-zone')
    <div class="btn-group" role="group">
        {{-- Legacy : bouton « Nouvelle demande d'intervention » pointant sur
             clt_tache.php?id_poste=… Ici les deux paramètres du formulaire de
             création pré-sélectionnent le matériel concerné. --}}
        <a href="{!! route('espace-client.demandes-interventions.create', [
            'elementable_type' => \App\Models\Poste::class,
            'elementable_id' => $poste->id,
        ]) !!}" class="btn btn-primary">
            <i class="fa-light fa-plus"></i> Nouvelle demande d’intervention
        </a>
        <x-btn-back-list :url="route('espace-client.postes.list', session('espace-client-postes-qs', []))" />
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h2 class="card-title h5 mb-0"><i class="fa-light fa-desktop"></i> Identification</h2>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <dl class="mb-0">
                        <dt>Nom du poste</dt>
                        <dd>{{ $poste->nom ?: '—' }}</dd>
                        <dt>Site</dt>
                        <dd>{{ $poste->site?->nom ?: '—' }}</dd>
                        <dt>Service</dt>
                        <dd class="mb-0">{{ $poste->service?->nom ?: '—' }}</dd>
                    </dl>
                </div><!-- .col-* -->
                <div class="col-md-4">
                    <dl class="mb-0">
                        <dt>Modèle</dt>
                        <dd>{{ $poste->modelePoste?->libelleComplet() ?: '—' }}</dd>
                        <dt>N° de série</dt>
                        <dd>{{ $poste->numero_serie ?: '—' }}</dd>
                        <dt>Système d’exploitation</dt>
                        <dd class="mb-0">{{ $poste->os?->libelle ?: '—' }}</dd>
                    </dl>
                </div><!-- .col-* -->
                <div class="col-md-4">
                    <dl class="mb-0">
                        <dt>Date d’achat</dt>
                        <dd>{{ $poste->date_achat?->format('d/m/Y') ?: '—' }}</dd>
                        <dt>Durée de garantie</dt>
                        <dd>
                            @if ($poste->duree_garantie_mois)
                                {{ $poste->duree_garantie_mois }} mois
                                @if ($poste->date_achat)
                                    <span class="text-body-secondary">
                                        (jusqu’au {{ $poste->date_achat->copy()->addMonths($poste->duree_garantie_mois)->format('d/m/Y') }})
                                    </span>
                                @endif
                            @else
                                —
                            @endif
                        </dd>
                        <dt>N° de série de l’OS</dt>
                        <dd class="mb-0">{{ $poste->numero_serie_os ?: '—' }}</dd>
                    </dl>
                </div><!-- .col-* -->
            </div><!-- .row -->
        </div><!-- .card-body -->
    </div><!-- .card -->

    <div class="card mt-3">
        <div class="card-header">
            <h2 class="card-title h5 mb-0"><i class="fa-light fa-microchip"></i> Configuration matérielle</h2>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <dl class="mb-0">
                        <dt>Processeur</dt>
                        <dd>{{ $poste->processeur?->nom ?: '—' }}</dd>
                        <dt>Fréquence</dt>
                        <dd class="mb-0">{{ $poste->frequence_processeur ?: '—' }}</dd>
                    </dl>
                </div><!-- .col-* -->
                <div class="col-md-4">
                    <dl class="mb-0">
                        <dt>Disque dur</dt>
                        <dd>{{ $poste->capacite_disque_dur_go ? $poste->capacite_disque_dur_go.' Go' : '—' }}</dd>
                        <dt>Mémoire</dt>
                        <dd class="mb-0">
                            {{ $poste->capacite_memoire_mo ? $poste->capacite_memoire_mo.' Mo' : '—' }}
                            @if ($poste->typeMemoire)
                                <span class="text-body-secondary">({{ $poste->typeMemoire->libelle }})</span>
                            @endif
                        </dd>
                    </dl>
                </div><!-- .col-* -->
                <div class="col-md-4">
                    <dl class="mb-0">
                        <dt>Emplacements mémoire</dt>
                        <dd>{{ $poste->nombre_emplacements_memoire ?? '—' }}</dd>
                        <dt>Emplacements libres</dt>
                        <dd class="mb-0">{{ $poste->nombre_emplacements_libres ?? '—' }}</dd>
                    </dl>
                </div><!-- .col-* -->
            </div><!-- .row -->
        </div><!-- .card-body -->
    </div><!-- .card -->

    {{-- Seul bloc modifiable de la fiche, et seulement pour un administrateur
         client (PostePolicy::update()). Pour les autres profils, le même contenu
         est simplement affiché. --}}
    <div class="card mt-3">
        <div class="card-header">
            <h2 class="card-title h5 mb-0"><i class="fa-light fa-clock-rotate-left"></i> Détails / Chronologie</h2>
        </div>
        @if ($peutModifierNotes)
            <form action="{{ route('espace-client.postes.update', $poste) }}" method="POST"
                accept-charset="UTF-8" novalidate>
                @csrf
                @method('PUT')
                <div class="card-body">
                    <label for="notes" class="form-label visually-hidden">Détails / Chronologie</label>
                    <textarea name="notes" id="notes" rows="10" class="form-control">{{ old('notes', $poste->notes) }}</textarea>
                    <div class="form-text">
                        Seul champ de cette fiche que vous pouvez modifier ; les autres informations sont tenues à jour
                        par AXN.
                    </div>
                </div><!-- .card-body -->
                <div class="card-footer">
                    <x-btn-save />
                </div><!-- .card-footer -->
            </form>
        @else
            <div class="card-body">
                @if ($poste->notes)
                    <p class="mb-0" style="white-space: pre-line;">{{ $poste->notes }}</p>
                @else
                    <p class="text-body-secondary mb-0">Aucun détail renseigné.</p>
                @endif
            </div><!-- .card-body -->
        @endif
    </div><!-- .card -->

    @include('espace-client.postes.partials.composants')

    @include('espace-client.partials.demandes-interventions-liees')
@endsection
