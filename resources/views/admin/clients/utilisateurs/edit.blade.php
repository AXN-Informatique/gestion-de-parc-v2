@extends('layouts.admin', [
    'title' => 'Modifier un utilisateur',
    'titlePage' => 'Modifier un utilisateur',
    'titlePageComplement' => e($client->raison_sociale).' — '.e($utilisateur->nomComplet()),
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.utilisateurs.create', $client)"
            title="Ajouter un utilisateur" />
        <a href="{{ route('admin.clients.edit', $client) }}#support" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <form action="{{ route('admin.clients.utilisateurs.update', [$client, $utilisateur]) }}" method="POST" accept-charset="UTF-8" novalidate>
        @csrf
        @method('PUT')
        @include('admin.clients.utilisateurs.partials.form')
    </form>
@endsection
