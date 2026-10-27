@extends('layouts.admin', [
    'title' => 'Procédures',
    'titlePage' => 'Procédures',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.procedures.list', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.procedures.create', $client)"
            title="Ajouter une procédure" />
        <a href="{!! route('admin.clients.edit', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <div id="procedures-list-content-wrapper">
        <x-clients.listing-card :items="$procedures" :action="route('admin.clients.procedures.list', $client)" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.procedures.list', $client)">
                @include('admin.clients.procedures.partials.list-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #procedures-list-content-wrapper -->
@endsection

@include('search-helpers::init-features')
