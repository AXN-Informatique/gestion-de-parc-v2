@extends('layouts.admin', [
    'title' => 'Ajouter un utilisateur',
    'titlePage' => 'Ajouter un utilisateur',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <a href="{{ route('admin.clients.edit', $client) }}#support" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <form action="{{ route('admin.clients.utilisateurs.store', $client) }}" method="POST" accept-charset="UTF-8" novalidate>
        @csrf
        @include('admin.clients.utilisateurs.partials.form')
    </form>
@endsection
