@extends('layouts.admin', [
    'title' => 'Utilisateurs archivés',
    'titlePage' => 'Utilisateurs archivés',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.utilisateurs.archives', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.clients.utilisateurs.list', ['client' => $client] + session('clients-utilisateurs-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="clients-utilisateurs-archives-content-wrapper">
        <x-clients.listing-card :items="$utilisateurs" :action="route('admin.clients.utilisateurs.archives', $client)" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.utilisateurs.archives', $client)">
                @include('admin.clients.utilisateurs.partials.archives-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #clients-utilisateurs-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
