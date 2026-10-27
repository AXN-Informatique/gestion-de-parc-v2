@extends('layouts.admin', [
    'title' => 'Éléments télécom',
    'titlePage' => 'Éléments télécom',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.elements-telecom.list', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.elements-telecom.create', $client)"
            title="Ajouter un élément télécom" />
        <x-btn-archives :url="route('admin.clients.elements-telecom.archives', $client)">
            <x-slot:end-content>
                <span class="badge text-bg-light">{{ $elementsTelecomArchives }}</span>
            </x-slot>
        </x-btn-archives>
        <a href="{!! route('admin.clients.edit', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <div id="clients-elements-telecom-list-content-wrapper">
        <x-clients.listing-card :items="$elementsTelecom" :action="route('admin.clients.elements-telecom.list', $client)" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.elements-telecom.list', $client)">
                @include('admin.clients.elements-telecom.partials.list-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #clients-elements-telecom-list-content-wrapper -->
@endsection

@include('search-helpers::init-features')
