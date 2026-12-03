@extends('layouts.admin', [
    'title' => 'Objets de compte-rendu',
    'titlePage' => 'Objets de compte-rendu',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.objets-compte-rendu.list', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.objets-compte-rendu.create', $client)"
            title="Ajouter un objet de compte-rendu" />
        <x-btn-archives :url="route('admin.clients.objets-compte-rendu.archives', $client)">
            <x-slot:end-content>
                <span class="badge text-bg-light">{{ $objetsCompteRenduArchives }}</span>
            </x-slot>
        </x-btn-archives>
        <a href="{{ route('admin.clients.edit', $client) }}#support" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <div id="objets-compte-rendu-list-content-wrapper">
        <x-clients.listing-card :items="$objetsCompteRendu" :action="route('admin.clients.objets-compte-rendu.list', $client)" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.objets-compte-rendu.list', $client)">
                @include('admin.clients.objets-compte-rendu.partials.list-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #objets-compte-rendu-list-content-wrapper -->
@endsection

@include('search-helpers::init-features')
