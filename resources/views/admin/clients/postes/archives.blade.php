@extends('layouts.admin', [
    'title' => 'Postes archivés',
    'titlePage' => 'Postes archivés',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.postes.archives', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.clients.postes.list', ['client' => $client] + session('clients-postes-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="clients-postes-archives-content-wrapper">
        <x-clients.listing-card :items="$postes" :action="route('admin.clients.postes.archives', $client)" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.postes.archives', $client)">
                @include('admin.clients.postes.partials.archives-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #clients-postes-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
