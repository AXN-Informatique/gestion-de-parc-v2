@extends('layouts.admin', [
    'title' => 'Modifier une demande d’intervention',
    'titlePage' => 'Demande d’intervention n° '.$demande->numero_ticket_client,
    'titlePageComplement' => e($client->raison_sociale).($demande->titre ? ' — '.e($demande->titre) : ''),
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.demandes-interventions.create', $client)"
            title="Ajouter une demande" />
        {{-- Sorties documentaires de la fiche complète : demande et tous ses
             comptes-rendus (legacy : liens « imprimer », « PDF » et « envoyer
             par e-mail » de clt_tache.php). --}}
        <a href="{!! route('admin.clients.demandes-interventions.fiche', [$client, $demande]) !!}" target="_blank"
            rel="noopener" class="btn btn-outline-secondary">
            <i class="fa-light fa-print"></i> Imprimer
        </a>
        <a href="{!! route('admin.clients.demandes-interventions.fiche.pdf', [$client, $demande]) !!}" target="_blank"
            rel="noopener" class="btn btn-outline-secondary">
            <i class="fa-light fa-file-pdf"></i> PDF
        </a>
        <a href="{!! route('admin.clients.demandes-interventions.envoi-mail', [$client, $demande]) !!}"
            class="btn btn-outline-secondary">
            <i class="fa-light fa-envelope"></i> Envoyer par e-mail
        </a>
        <a href="{!! route('admin.clients.demandes-interventions.list', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour à la liste
        </a>
    </div>
@endsection

@section('content')
    <form action="{{ route('admin.clients.demandes-interventions.update', [$client, $demande]) }}" method="POST"
        accept-charset="UTF-8" novalidate>
        @csrf
        @method('PUT')
        @include('admin.clients.demandes-interventions.partials.form')
    </form>

    @include('admin.clients.demandes-interventions.partials.interventions')

    @include('admin.clients.demandes-interventions.partials.fichiers')
@endsection
