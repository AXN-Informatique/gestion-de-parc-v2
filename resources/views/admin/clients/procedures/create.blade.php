@extends('layouts.admin', [
    'title' => 'Ajouter une procédure',
    'titlePage' => 'Ajouter une procédure',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <a href="{!! route('admin.clients.edit', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <form action="{{ route('admin.clients.procedures.store', $client) }}" method="POST" accept-charset="UTF-8" novalidate>
        @csrf
        @include('admin.clients.procedures.partials.form')
    </form>

    {{-- Le legacy affichait le même message : les fichiers ne peuvent être
         attachés qu'à une procédure déjà enregistrée. --}}
    <div class="alert alert-info mt-3">
        <i class="fa-light fa-circle-info"></i>
        Enregistrez la procédure pour pouvoir y attacher des fichiers.
    </div>
@endsection
