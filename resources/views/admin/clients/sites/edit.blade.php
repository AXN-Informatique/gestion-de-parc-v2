@extends('layouts.admin', [
    'title' => 'Modifier un site',
    'titlePage' => 'Modifier un site',
    'titlePageComplement' => e($client->raison_sociale).' — '.e($site->nom),
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.sites.create', $client)"
            title="Ajouter un site" />
        <a href="{!! route('admin.clients.edit', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <form action="{{ route('admin.clients.sites.update', [$client, $site]) }}" method="POST" accept-charset="UTF-8" novalidate>
        @csrf
        @method('PUT')
        @include('admin.clients.sites.partials.form')
    </form>
@endsection
