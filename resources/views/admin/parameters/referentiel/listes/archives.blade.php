@extends('layouts.admin', [
    'title' => 'Éléments de listes archivés',
    'titlePage' => 'Éléments de listes archivés',
    'titlePageComplement' => 'Éléments retirés de la saisie, restaurables à tout moment',
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.parameters.referentiel.listes.archives')" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.parameters.referentiel.listes.list', session('referentiel-listes-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="referentiel-listes-archives-content-wrapper">
        <x-clients.listing-card :items="$listes" :action="route('admin.parameters.referentiel.listes.archives')" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.parameters.referentiel.listes.archives')">
                @include('admin.parameters.referentiel.listes.partials.archives-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #referentiel-listes-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
