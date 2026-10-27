@extends('layouts.admin', [
    'title' => 'Sites archivés',
    'titlePage' => 'Sites archivés',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.sites.archives', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.clients.sites.list', ['client' => $client] + session('clients-sites-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="clients-sites-archives-content-wrapper">
        <x-clients.listing-card :items="$sites" :action="route('admin.clients.sites.archives', $client)" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.sites.archives', $client)">
                @include('admin.clients.sites.partials.archives-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #clients-sites-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
