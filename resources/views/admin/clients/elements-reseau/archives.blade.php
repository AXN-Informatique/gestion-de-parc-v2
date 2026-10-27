@extends('layouts.admin', [
    'title' => 'Éléments réseau archivés',
    'titlePage' => 'Éléments réseau archivés',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.elements-reseau.archives', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.clients.elements-reseau.list', ['client' => $client] + session('clients-elements-reseau-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="clients-elements-reseau-archives-content-wrapper">
        <x-clients.listing-card :items="$elementsReseau" :action="route('admin.clients.elements-reseau.archives', $client)" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.elements-reseau.archives', $client)">
                @include('admin.clients.elements-reseau.partials.archives-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #clients-elements-reseau-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
