@extends('layouts.admin', [
    'title' => 'Licences archivées',
    'titlePage' => 'Licences archivées',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.logiciels.archives', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.clients.logiciels.list', ['client' => $client] + session('clients-logiciels-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="clients-logiciels-archives-content-wrapper">
        <x-clients.listing-card :items="$clientsLogiciels" :action="route('admin.clients.logiciels.archives', $client)" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.logiciels.archives', $client)">
                @include('admin.clients.logiciels.partials.archives-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #clients-logiciels-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
