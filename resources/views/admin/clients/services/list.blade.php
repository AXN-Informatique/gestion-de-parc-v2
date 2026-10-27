@extends('layouts.admin', [
    'title' => 'Services internes',
    'titlePage' => 'Services internes',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.services.list', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.services.create', $client)"
            title="Ajouter un service" />
        <x-btn-archives :url="route('admin.clients.services.archives', $client)">
            <x-slot:end-content>
                <span class="badge text-bg-light">{{ $servicesArchives }}</span>
            </x-slot>
        </x-btn-archives>
        <a href="{!! route('admin.clients.edit', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <div id="clients-services-list-content-wrapper">
        <x-clients.listing-card :items="$services" :action="route('admin.clients.services.list', $client)" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.services.list', $client)">
                @include('admin.clients.services.partials.list-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #clients-services-list-content-wrapper -->
@endsection

@include('search-helpers::init-features')
