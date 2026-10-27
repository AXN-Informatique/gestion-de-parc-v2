@extends('layouts.admin', [
    'title' => 'Ajouter un protocole réseau',
    'titlePage' => 'Ajouter un protocole réseau',
    'titlePageComplement' => e($client->raison_sociale).' — '.e($poste->nom),
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <a href="{!! route('admin.clients.postes.edit', [$client, $poste]) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au poste
        </a>
    </div>
@endsection

@section('content')
    <form action="{{ route('admin.clients.postes.protocoles.store', [$client, $poste]) }}" method="POST"
        accept-charset="UTF-8" novalidate>
        @csrf
        @include('admin.clients.postes.protocoles.partials.form')
    </form>
@endsection
