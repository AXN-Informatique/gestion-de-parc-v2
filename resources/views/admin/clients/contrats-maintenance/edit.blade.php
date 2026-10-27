@extends('layouts.admin', [
    'title' => 'Modifier un contrat de maintenance',
    'titlePage' => 'Modifier un contrat de maintenance',
    'titlePageComplement' => e($client->raison_sociale).' — '.e($contratMaintenance->numero_contrat),
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.contrats-maintenance.create', $client)"
            title="Ajouter un contrat de maintenance" />
        <a href="{!! route('admin.clients.contrats-maintenance.synthese', [$client, $contratMaintenance]) !!}"
            class="btn btn-outline-secondary">
            <i class="fa-light fa-chart-line"></i> Suivi du solde
        </a>
        <a href="{!! route('admin.clients.edit', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <form action="{{ route('admin.clients.contrats-maintenance.update', [$client, $contratMaintenance]) }}" method="POST" accept-charset="UTF-8" novalidate>
        @csrf
        @method('PUT')
        @include('admin.clients.contrats-maintenance.partials.form')
    </form>

    {{-- Derniers mois enregistrés, en lecture seule : aucun recalcul n'est
         déclenché par cet affichage. --}}
    @include('admin.clients.contrats-maintenance.partials.historique-solde', [
        'lienComplet' => route('admin.clients.contrats-maintenance.synthese', [$client, $contratMaintenance]),
    ])
@endsection
