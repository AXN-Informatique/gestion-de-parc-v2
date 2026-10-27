@extends('layouts.admin', [
    'title' => 'Modifier une imprimante',
    'titlePage' => 'Modifier une imprimante',
    'titlePageComplement' => e($client->raison_sociale).' — '.e($imprimante->nom),
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.imprimantes.create', $client)"
            title="Ajouter une imprimante" />
        <a href="{!! route('admin.clients.edit', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <form action="{{ route('admin.clients.imprimantes.update', [$client, $imprimante]) }}" method="POST" accept-charset="UTF-8" novalidate>
        @csrf
        @method('PUT')
        @include('admin.clients.imprimantes.partials.form')
    </form>
@endsection
