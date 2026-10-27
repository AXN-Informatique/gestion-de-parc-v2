@extends('layouts.admin', [
    'title' => 'Ajouter un compte-rendu d’intervention',
    'titlePage' => 'Ajouter un compte-rendu d’intervention',
    'titlePageComplement' => e($client->raison_sociale).' — demande n° '.$demande->numero_ticket_client,
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <a href="{!! route('admin.clients.demandes-interventions.edit', [$client, $demande]) !!}"
            class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour à la demande
        </a>
    </div>
@endsection

@section('content')
    <form action="{{ route('admin.clients.demandes-interventions.interventions.store', [$client, $demande]) }}"
        method="POST" accept-charset="UTF-8" novalidate>
        @csrf
        @include('admin.clients.demandes-interventions.interventions.partials.form')
    </form>

    <div class="alert alert-info mt-3">
        <i class="fa-light fa-circle-info"></i>
        Enregistrez le compte-rendu pour pouvoir y attacher des fichiers.
    </div>
@endsection
