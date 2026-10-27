@extends('layouts.admin', [
    'title' => 'Journal des connexions',
    'titlePage' => 'Journal des connexions',
    'titlePageComplement' => 'Accès à l’extranet client',
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.journal-connexions.list')" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        {{-- Les critères de recherche/tri courants sont repris dans l'URL pour que
             l'export corresponde exactement aux lignes affichées (« page » exclu :
             l'export n'est pas paginé). --}}
        <a href="{!! route('admin.clients.journal-connexions.export', request()->except('page')) !!}"
            class="btn btn-outline-secondary" title="Exporter les connexions affichées">
            <i class="fa-light fa-file-excel"></i> Exporter
        </a>
        <a href="{!! route('admin.clients.list') !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour aux clients
        </a>
    </div>
@endsection

@section('content')
    <div id="clients-journal-connexions-list-content-wrapper">
        <x-clients.listing-card :items="$connexions" :action="route('admin.clients.journal-connexions.list')" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.journal-connexions.list')">
                @include('admin.clients.journal-connexions.partials.list-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #clients-journal-connexions-list-content-wrapper -->
@endsection

@include('search-helpers::init-features')
