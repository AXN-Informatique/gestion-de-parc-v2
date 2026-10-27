{{--
    Fiche d'une imprimante du client connecté (legacy `clt_imprimante.php` vu
    depuis un compte client), **en lecture seule intégrale** — administrateur
    client compris : le legacy verrouillait tous les champs de cet écran hors
    profil AXN, et ImprimantePolicy répond `false` à `update` pour tout `Client`.

    Le champ « Commentaires » (note d'exploitation AXN, chiffrée en base) n'est
    pas transmis à cette vue : le legacy le réservait au profil `ADM`.

    Variables attendues : `$client`, `$imprimante`, `$demandesInterventions`.
--}}
@extends('layouts.espace-client', [
    'title' => 'Imprimante '.($imprimante->nom ?: '#'.$imprimante->id),
    'titlePage' => $imprimante->nom ?: 'Imprimante sans nom',
    'titlePageComplement' => $imprimante->modeleImprimante ? e($imprimante->modeleImprimante->libelleComplet()) : null,
])

@section('context-zone')
    <div class="btn-group" role="group">
        {{-- Legacy : bouton « Nouvelle demande d'intervention » pointant sur
             clt_tache.php?id_imprimante=… Ici les deux paramètres du formulaire de
             création pré-sélectionnent le matériel concerné. --}}
        <a href="{!! route('espace-client.demandes-interventions.create', [
            'elementable_type' => \App\Models\Imprimante::class,
            'elementable_id' => $imprimante->id,
        ]) !!}" class="btn btn-primary">
            <i class="fa-light fa-plus"></i> Nouvelle demande d’intervention
        </a>
        <x-btn-back-list :url="route('espace-client.imprimantes.list', session('espace-client-imprimantes-qs', []))" />
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h2 class="card-title h5 mb-0"><i class="fa-light fa-print"></i> Identification</h2>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <dl class="mb-0">
                        <dt>Nom</dt>
                        <dd>{{ $imprimante->nom ?: '—' }}</dd>
                        <dt>Modèle</dt>
                        <dd class="mb-0">{{ $imprimante->modeleImprimante?->libelleComplet() ?: '—' }}</dd>
                    </dl>
                </div><!-- .col-* -->
                <div class="col-md-4">
                    <dl class="mb-0">
                        <dt>N° de série</dt>
                        <dd>{{ $imprimante->numero_serie ?: '—' }}</dd>
                        <dt>Site</dt>
                        <dd class="mb-0">{{ $imprimante->site?->nom ?: '—' }}</dd>
                    </dl>
                </div><!-- .col-* -->
                <div class="col-md-4">
                    <dl class="mb-0">
                        <dt>Chemin réseau</dt>
                        <dd class="mb-0">
                            @if ($imprimante->chemin_reseau)
                                <span class="font-monospace">{{ $imprimante->chemin_reseau }}</span>
                            @else
                                —
                            @endif
                        </dd>
                    </dl>
                </div><!-- .col-* -->
            </div><!-- .row -->
        </div><!-- .card-body -->
    </div><!-- .card -->

    <div class="card mt-3">
        <div class="card-header">
            <h2 class="card-title h5 mb-0">
                <i class="fa-light fa-desktop"></i> Postes sur lesquels cette imprimante est installée
                <span class="badge text-bg-secondary">{{ $imprimante->postes->count() }}</span>
            </h2>
        </div>
        <div class="card-body">
            <ul class="list-unstyled mb-0">
                @forelse ($imprimante->postes as $poste)
                    <li>
                        {{-- Un poste archivé reste affiché (RT-4d) mais n'est plus
                             cliquable : sa fiche n'est plus servie (le binding du
                             portail n'inclut pas la corbeille). --}}
                        @if ($poste->trashed())
                            {{ $poste->nom ?: 'Poste #'.$poste->id }}
                            <span class="badge text-bg-light text-body-secondary">archivé</span>
                        @else
                            <a href="{!! route('espace-client.postes.show', $poste) !!}">
                                {{ $poste->nom ?: 'Poste #'.$poste->id }}
                            </a>
                        @endif
                        @if ($poste->pivot->est_locale)
                            <span class="badge text-bg-secondary">locale</span>
                        @endif
                    </li>
                @empty
                    <li class="text-body-secondary">Cette imprimante n’est rattachée à aucun poste.</li>
                @endforelse
            </ul>
        </div><!-- .card-body -->
    </div><!-- .card -->

    @include('espace-client.partials.demandes-interventions-liees')
@endsection
