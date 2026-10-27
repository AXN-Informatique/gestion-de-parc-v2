@extends('layouts.admin', [
    'title' => 'Services internes archivés',
    'titlePage' => 'Services internes archivés',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.services.archives', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.clients.services.list', ['client' => $client] + session('clients-services-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="clients-services-archives-content-wrapper">
        <x-clients.listing-card :items="$services" :action="route('admin.clients.services.archives', $client)" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.services.archives', $client)">
                @include('admin.clients.services.partials.archives-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #clients-services-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
