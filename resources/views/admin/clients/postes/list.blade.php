@extends('layouts.admin', [
    'title' => 'Postes',
    'titlePage' => 'Postes',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.postes.list', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.postes.create', $client)"
            title="Ajouter un poste" />
        <x-btn-archives :url="route('admin.clients.postes.archives', $client)">
            <x-slot:end-content>
                <span class="badge text-bg-light">{{ $postesArchives }}</span>
            </x-slot>
        </x-btn-archives>
        {{-- Les critères de recherche/tri courants sont repris dans l'URL pour que
             l'export corresponde exactement aux lignes affichées (« page » exclu :
             l'export n'est pas paginé). --}}
        <a href="{{ route('admin.clients.postes.export', ['client' => $client] + request()->except('page')) }}"
            class="btn btn-outline-secondary" title="Exporter les postes affichés">
            <i class="fa-light fa-file-excel"></i> Exporter
        </a>
        <a href="{{ route('admin.clients.edit', $client) }}#parc" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <div id="clients-postes-list-content-wrapper">
        <x-clients.listing-card :items="$postes" :action="route('admin.clients.postes.list', $client)" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.postes.list', $client)">
                @include('admin.clients.postes.partials.list-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #clients-postes-list-content-wrapper -->
@endsection

@include('search-helpers::init-features')
