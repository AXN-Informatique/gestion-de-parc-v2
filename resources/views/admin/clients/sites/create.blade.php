@extends('layouts.admin', [
    'title' => 'Ajouter un site',
    'titlePage' => 'Ajouter un site',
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
    <form action="{{ route('admin.clients.sites.store', $client) }}" method="POST" accept-charset="UTF-8" novalidate>
        @csrf
        @include('admin.clients.sites.partials.form')
    </form>
@endsection
