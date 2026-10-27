@extends('layouts.admin', [
    'title' => 'Ajouter une demande d’intervention',
    'titlePage' => 'Ajouter une demande d’intervention',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <a href="{!! route('admin.clients.demandes-interventions.list', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour à la liste
        </a>
    </div>
@endsection

@section('content')
    <form action="{{ route('admin.clients.demandes-interventions.store', $client) }}" method="POST"
        accept-charset="UTF-8" novalidate>
        @csrf
        @include('admin.clients.demandes-interventions.partials.form')
    </form>

    {{-- Même contrainte que le legacy : un compte-rendu et un fichier joint ne
         peuvent être rattachés qu'à une demande déjà enregistrée. --}}
    <div class="alert alert-info mt-3">
        <i class="fa-light fa-circle-info"></i>
        Enregistrez la demande pour pouvoir y ajouter des comptes-rendus d’intervention et des fichiers joints.
    </div>
@endsection
