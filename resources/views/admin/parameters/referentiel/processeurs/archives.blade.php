@extends('layouts.admin', [
    'title' => 'Processeurs archivés',
    'titlePage' => 'Processeurs archivés',
    'titlePageComplement' => 'Processeurs retirés de la saisie, restaurables à tout moment',
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.parameters.referentiel.processeurs.archives')" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.parameters.referentiel.processeurs.list', session('referentiel-processeurs-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="referentiel-processeurs-archives-content-wrapper">
        <x-clients.listing-card :items="$processeurs" :action="route('admin.parameters.referentiel.processeurs.archives')" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.parameters.referentiel.processeurs.archives')">
                @include('admin.parameters.referentiel.processeurs.partials.archives-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #referentiel-processeurs-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
