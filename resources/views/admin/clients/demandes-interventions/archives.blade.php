@extends('layouts.admin', [
    'title' => 'Demandes d’intervention archivées',
    'titlePage' => 'Demandes d’intervention archivées',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.demandes-interventions.archives', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.clients.demandes-interventions.list', ['client' => $client] + session('demandes-interventions-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="demandes-interventions-archives-content-wrapper">
        <x-clients.listing-card :items="$demandes" :action="route('admin.clients.demandes-interventions.archives', $client)" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.demandes-interventions.archives', $client)">
                @include('admin.clients.demandes-interventions.partials.list-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #demandes-interventions-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
