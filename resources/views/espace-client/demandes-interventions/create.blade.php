@extends('layouts.espace-client', [
    'title' => 'Nouvelle demande d’intervention',
    'titlePage' => 'Nouvelle demande d’intervention',
])

@section('context-zone')
    <x-btn-back-list :url="route('espace-client.demandes-interventions.list', session('espace-client-demandes-interventions-qs', []))" />
@endsection

@section('content')
    @php
        // Pré-sélection du matériel concerné quand la création est lancée depuis
        // une fiche poste ou imprimante (Lot 2), qui passe `elementable_type` et
        // `elementable_id` en query string — équivalent du `clt_tache.php?id_poste=…`
        // du legacy.
        //
        // Les deux valeurs sont posées sur le modèle vide plutôt que transmises
        // par le contrôleur : le partial de formulaire les lit déjà là, et `old()`
        // reste prioritaire en cas de renvoi après erreur de validation. Aucun
        // risque d'injection — elles ne servent qu'à comparer aux options
        // construites côté serveur, jamais rendues telles quelles — et aucun
        // risque d'écriture : ce modèle n'est jamais enregistré, seul le POST
        // suivant l'est, via DemandeInterventionRequest.
        if (!$demande->exists && request()->filled('elementable_type')) {
            $demande->elementable_type = request()->query('elementable_type');
            $demande->elementable_id = request()->query('elementable_id');
        }
    @endphp

    <form action="{{ route('espace-client.demandes-interventions.store') }}" method="POST"
        accept-charset="UTF-8" novalidate>
        @csrf
        @include('espace-client.demandes-interventions.partials.form')
    </form>
@endsection
