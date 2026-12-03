{{--
    Fiche d'une procédure documentaire du client connecté (legacy `procedure.php`
    vu depuis un compte client), **en lecture seule intégrale** — administrateur
    client compris : le legacy n'ouvrait le formulaire en écriture que pour le
    profil AXN et posait `readonly` sur tous les champs sinon. ProcedurePolicy
    répond `false` à `create`/`update` pour tout `Client`, et aucune route
    d'écriture n'existe sur ce domaine côté portail.

    La fiche n'est servie que pour une procédure « visible client » appartenant au
    client connecté (ProcedurePolicy::view) — règle plus stricte que celle du
    legacy, qui ne contrôlait ici que l'appartenance (bug corrigé, cf. le docblock
    de la policy).

    La description est affichée en clair : le déchiffrement est assuré par le cast
    `encrypted` du modèle.

    Variables attendues : `$client`, `$procedure`, `$fichiers`.
--}}
@extends('layouts.espace-client', [
    'title' => 'Procédure '.e($procedure->titre ?: '#'.$procedure->id),
    'titlePage' => $procedure->titre ?: 'Procédure sans titre',
])

@section('context-zone')
    <div class="btn-group" role="group">
        {{-- Remplace la popup legacy `procedure_print_pop.php` (qui imprimait la
             description sans la déchiffrer et sans le moindre contrôle d'accès) :
             une impression de la page courante, déjà servie par la policy. Une
             ligne de JS natif, aucune dépendance au bundle du back-office — que
             ce layout ne charge pas. --}}
        <a href="#" onclick="window.print(); return false;" class="btn btn-outline-secondary">
            <i class="fa-light fa-print"></i> Imprimer
        </a>
        <x-btn-back-list :url="route('espace-client.procedures.list', session('espace-client-procedures-qs', []))" />
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h2 class="card-title h5 mb-0"><i class="fa-light fa-file-lines"></i> Procédure</h2>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <dl class="mb-0">
                        <dt>Titre</dt>
                        <dd class="mb-0">{{ $procedure->titre ?: '—' }}</dd>
                    </dl>
                </div><!-- .col-* -->
                <div class="col-md-3">
                    <dl class="mb-0">
                        <dt>Créée le</dt>
                        <dd class="mb-0">{{ $procedure->date_creation?->format('d/m/Y') ?: '—' }}</dd>
                    </dl>
                </div><!-- .col-* -->
                <div class="col-md-3">
                    <dl class="mb-0">
                        <dt>Révisée le</dt>
                        <dd class="mb-0">{{ $procedure->date_revision?->format('d/m/Y') ?: '—' }}</dd>
                    </dl>
                </div><!-- .col-* -->
            </div><!-- .row -->

            <dl class="mt-3 mb-0">
                <dt>Description</dt>
                <dd class="mb-0">
                    @if ($procedure->description)
                        <div class="text-break" style="white-space: pre-wrap;">{{ $procedure->description }}</div>
                    @else
                        —
                    @endif
                </dd>
            </dl>
        </div><!-- .card-body -->
    </div><!-- .card -->

    @include('espace-client.procedures.partials.fichiers')
@endsection
