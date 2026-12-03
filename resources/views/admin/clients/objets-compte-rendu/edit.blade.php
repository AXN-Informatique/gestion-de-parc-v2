@extends('layouts.admin', [
    'title' => 'Modifier un objet de compte-rendu',
    'titlePage' => 'Modifier un objet de compte-rendu',
    'titlePageComplement' => e($client->raison_sociale).' — '.e($objetCompteRendu->libelle),
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.objets-compte-rendu.create', $client)"
            title="Ajouter un objet de compte-rendu" />
        <a href="{{ route('admin.clients.edit', $client) }}#support" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <form action="{{ route('admin.clients.objets-compte-rendu.update', [$client, $objetCompteRendu]) }}" method="POST"
        accept-charset="UTF-8" novalidate>
        @csrf
        @method('PUT')
        @include('admin.clients.objets-compte-rendu.partials.form')
    </form>
@endsection
