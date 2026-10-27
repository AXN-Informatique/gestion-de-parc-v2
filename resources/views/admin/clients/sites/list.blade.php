@extends('layouts.admin', [
    'title' => 'Sites',
    'titlePage' => 'Sites',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.sites.list', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.sites.create', $client)"
            title="Ajouter un site" />
        <x-btn-archives :url="route('admin.clients.sites.archives', $client)">
            <x-slot:end-content>
                <span class="badge text-bg-light">{{ $sitesArchives }}</span>
            </x-slot>
        </x-btn-archives>
        <a href="{!! route('admin.clients.edit', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <div id="clients-sites-list-content-wrapper">
        <x-clients.listing-card :items="$sites" :action="route('admin.clients.sites.list', $client)" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.sites.list', $client)">
                @include('admin.clients.sites.partials.list-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #clients-sites-list-content-wrapper -->
@endsection

@include('search-helpers::init-features')
