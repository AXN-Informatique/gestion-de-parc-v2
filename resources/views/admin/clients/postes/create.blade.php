@extends('layouts.admin', [
    'title' => 'Ajouter un poste',
    'titlePage' => 'Ajouter un poste',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <a href="{{ route('admin.clients.edit', $client) }}#parc" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <div class="alert alert-info">
        Les composants du poste (utilisateurs, écrans, cartes réseau, périphériques, protocoles)
        se rattachent une fois le poste enregistré.
    </div>

    <form action="{{ route('admin.clients.postes.store', $client) }}" method="POST" accept-charset="UTF-8" novalidate>
        @csrf
        @include('admin.clients.postes.partials.form')
    </form>
@endsection
