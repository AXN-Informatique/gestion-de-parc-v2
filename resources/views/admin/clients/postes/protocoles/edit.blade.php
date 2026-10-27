@extends('layouts.admin', [
    'title' => 'Modifier un protocole réseau',
    'titlePage' => 'Modifier un protocole réseau',
    'titlePageComplement' => e($client->raison_sociale).' — '.e($poste->nom),
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.postes.protocoles.create', [$client, $poste])"
            title="Ajouter un protocole" />
        <a href="{!! route('admin.clients.postes.edit', [$client, $poste]) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au poste
        </a>
    </div>
@endsection

@section('content')
    <form action="{{ route('admin.clients.postes.protocoles.update', [$client, $poste, $protocole]) }}" method="POST"
        accept-charset="UTF-8" novalidate>
        @csrf
        @method('PUT')
        @include('admin.clients.postes.protocoles.partials.form')
    </form>
@endsection
