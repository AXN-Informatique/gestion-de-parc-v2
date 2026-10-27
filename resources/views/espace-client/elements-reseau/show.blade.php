{{--
    Fiche d'un élément réseau du client connecté (legacy `clt_element_reseau.php`
    vu depuis un compte client), **en lecture seule intégrale** — administrateur
    client compris : le legacy réservait l'édition au profil AXN et posait
    `readonly`/`disabled` sur tous les champs pour les profils client.
    ElementReseauPolicy répond `false` à `update` pour tout `Client`.

    Les caractéristiques sont affichées en clair : le masquage du legacy ne portait
    que sur le tableau de la liste. Le déchiffrement est assuré par le cast
    `encrypted` du modèle.

    Variables attendues : `$client`, `$elementReseau`, `$demandesInterventions`.
--}}
@extends('layouts.espace-client', [
    'title' => 'Élément réseau '.($elementReseau->libelle ?: '#'.$elementReseau->id),
    'titlePage' => $elementReseau->libelle ?: 'Élément réseau sans libellé',
])

@section('context-zone')
    <div class="btn-group" role="group">
        {{-- Legacy : bouton « Nouvelle demande d'intervention » pointant sur
             clt_tache.php?id_element_reseau=… Ici les deux paramètres du
             formulaire de création pré-sélectionnent le matériel concerné. --}}
        <a href="{!! route('espace-client.demandes-interventions.create', [
            'elementable_type' => \App\Models\ElementReseau::class,
            'elementable_id' => $elementReseau->id,
        ]) !!}" class="btn btn-primary">
            <i class="fa-light fa-plus"></i> Nouvelle demande d’intervention
        </a>
        <x-btn-back-list :url="route('espace-client.elements-reseau.list', session('espace-client-elements-reseau-qs', []))" />
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h2 class="card-title h5 mb-0"><i class="fa-light fa-network-wired"></i> Identification</h2>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <dl class="mb-0">
                        <dt>Libellé</dt>
                        <dd class="mb-0">{{ $elementReseau->libelle ?: '—' }}</dd>
                    </dl>
                </div><!-- .col-* -->
                <div class="col-md-4">
                    <dl class="mb-0">
                        <dt>Adresse IP</dt>
                        <dd class="mb-0">
                            @if ($elementReseau->adresse_ip)
                                <span class="font-monospace">{{ $elementReseau->adresse_ip }}</span>
                            @else
                                —
                            @endif
                        </dd>
                    </dl>
                </div><!-- .col-* -->
                <div class="col-md-4">
                    <dl class="mb-0">
                        <dt>Statut</dt>
                        <dd class="mb-0">
                            @if ($elementReseau->actif)
                                <span class="badge text-bg-success">Actif</span>
                            @else
                                <span class="badge text-bg-light text-body-secondary">Archivé</span>
                            @endif
                        </dd>
                    </dl>
                </div><!-- .col-* -->
            </div><!-- .row -->

            <dl class="mt-3 mb-0">
                <dt>Caractéristiques</dt>
                <dd class="mb-0">
                    @if ($elementReseau->caracteristiques)
                        <div class="text-break" style="white-space: pre-wrap;">{{ $elementReseau->caracteristiques }}</div>
                    @else
                        —
                    @endif
                </dd>
            </dl>
        </div><!-- .card-body -->
    </div><!-- .card -->

    @include('espace-client.partials.demandes-interventions-liees')
@endsection
