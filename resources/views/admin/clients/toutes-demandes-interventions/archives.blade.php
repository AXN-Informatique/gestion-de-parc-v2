@extends('layouts.admin', [
    'title' => 'Demandes d’intervention archivées',
    'titlePage' => 'Demandes d’intervention archivées',
    'titlePageComplement' => 'Tous clients confondus',
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.toutes-demandes-interventions.archives')" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.clients.toutes-demandes-interventions.list', session('toutes-demandes-interventions-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="toutes-demandes-interventions-archives-content-wrapper">
        <x-clients.listing-card :items="$demandes" :action="route('admin.clients.toutes-demandes-interventions.archives')" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.toutes-demandes-interventions.archives')">
                @include('admin.clients.toutes-demandes-interventions.partials.table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #toutes-demandes-interventions-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
