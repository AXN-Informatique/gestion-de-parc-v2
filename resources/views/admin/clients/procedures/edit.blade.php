@extends('layouts.admin', [
    'title' => 'Modifier une procédure',
    'titlePage' => 'Modifier une procédure',
    'titlePageComplement' => e($client->raison_sociale).' — '.e($procedure->titre),
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.procedures.create', $client)"
            title="Ajouter une procédure" />
        <a href="{!! route('admin.clients.edit', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <form action="{{ route('admin.clients.procedures.update', [$client, $procedure]) }}" method="POST" accept-charset="UTF-8" novalidate>
        @csrf
        @method('PUT')
        @include('admin.clients.procedures.partials.form')
    </form>

    @include('admin.clients.procedures.partials.fichiers')
@endsection
