@extends('layouts.admin', [
    'title' => 'Modifier un élément télécom',
    'titlePage' => 'Modifier un élément télécom',
    'titlePageComplement' => e($client->raison_sociale).' — '.e($elementTelecom->libelle),
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.elements-telecom.create', $client)"
            title="Ajouter un élément télécom" />
        <a href="{!! route('admin.clients.edit', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <form action="{{ route('admin.clients.elements-telecom.update', [$client, $elementTelecom]) }}" method="POST" accept-charset="UTF-8" novalidate>
        @csrf
        @method('PUT')
        @include('admin.clients.elements-telecom.partials.form')
    </form>
@endsection
