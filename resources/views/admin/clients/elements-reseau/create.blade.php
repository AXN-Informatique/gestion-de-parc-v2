@extends('layouts.admin', [
    'title' => 'Ajouter un élément réseau',
    'titlePage' => 'Ajouter un élément réseau',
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
    <form action="{{ route('admin.clients.elements-reseau.store', $client) }}" method="POST" accept-charset="UTF-8" novalidate>
        @csrf
        @include('admin.clients.elements-reseau.partials.form')
    </form>
@endsection
