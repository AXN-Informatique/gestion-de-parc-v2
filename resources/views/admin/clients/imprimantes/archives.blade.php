@extends('layouts.admin', [
    'title' => 'Imprimantes archivées',
    'titlePage' => 'Imprimantes archivées',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.imprimantes.archives', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.clients.imprimantes.list', ['client' => $client] + session('clients-imprimantes-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="clients-imprimantes-archives-content-wrapper">
        <x-clients.listing-card :items="$imprimantes" :action="route('admin.clients.imprimantes.archives', $client)" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.imprimantes.archives', $client)">
                @include('admin.clients.imprimantes.partials.archives-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #clients-imprimantes-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
