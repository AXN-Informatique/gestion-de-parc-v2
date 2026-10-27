@extends('layouts.admin', [
    'title' => 'Modifier un service',
    'titlePage' => 'Modifier un service',
    'titlePageComplement' => e($client->raison_sociale).' — '.e($service->nom),
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.services.create', $client)"
            title="Ajouter un service" />
        <a href="{!! route('admin.clients.edit', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <form action="{{ route('admin.clients.services.update', [$client, $service]) }}" method="POST" accept-charset="UTF-8" novalidate>
        @csrf
        @method('PUT')
        @include('admin.clients.services.partials.form')
    </form>
@endsection
