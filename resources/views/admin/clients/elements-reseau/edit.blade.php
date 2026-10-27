@extends('layouts.admin', [
    'title' => 'Modifier un élément réseau',
    'titlePage' => 'Modifier un élément réseau',
    'titlePageComplement' => e($client->raison_sociale).' — '.e($elementReseau->libelle),
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.elements-reseau.create', $client)"
            title="Ajouter un élément réseau" />
        <a href="{!! route('admin.clients.edit', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <form action="{{ route('admin.clients.elements-reseau.update', [$client, $elementReseau]) }}" method="POST" accept-charset="UTF-8" novalidate>
        @csrf
        @method('PUT')
        @include('admin.clients.elements-reseau.partials.form')
    </form>
@endsection
