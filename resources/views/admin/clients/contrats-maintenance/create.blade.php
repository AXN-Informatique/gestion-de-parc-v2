@extends('layouts.admin', [
    'title' => 'Ajouter un contrat de maintenance',
    'titlePage' => 'Ajouter un contrat de maintenance',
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
    <div class="alert alert-info">
        Les sites couverts par le contrat et leur durée de déplacement se rattachent
        une fois le contrat enregistré.
    </div>

    <form action="{{ route('admin.clients.contrats-maintenance.store', $client) }}" method="POST" accept-charset="UTF-8" novalidate>
        @csrf
        @include('admin.clients.contrats-maintenance.partials.form')
    </form>
@endsection
