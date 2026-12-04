@extends('layouts.espace-client', [
    'title' => 'Nouvelle demande d’intervention',
    'titlePage' => 'Nouvelle demande d’intervention',
])

@section('context-zone')
    <x-btn-back-list :url="route('espace-client.demandes-interventions.list', session('espace-client-demandes-interventions-qs', []))" />
@endsection

@section('content')
    @php
        // Pré-sélection du matériel quand la création part d'une fiche poste ou imprimante (query string `elementable_type`
        // et `elementable_id`, cf. `clt_tache.php?id_poste=…` du legacy). Valeurs posées sur le modèle vide, lues par le partial ;
        // `old()` reste prioritaire. Sans risque : elles ne servent qu'à comparer aux options serveur, et ce modèle n'est jamais enregistré.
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
