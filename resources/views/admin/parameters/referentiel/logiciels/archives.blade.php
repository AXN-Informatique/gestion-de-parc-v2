@extends('layouts.admin', [
    'title' => 'Logiciels archivés',
    'titlePage' => 'Logiciels archivés',
    'titlePageComplement' => 'Logiciels retirés du catalogue proposé à la saisie, restaurables à tout moment',
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.parameters.referentiel.logiciels.archives')" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.parameters.referentiel.logiciels.list', session('referentiel-logiciels-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="referentiel-logiciels-archives-content-wrapper">
        <x-clients.listing-card :items="$logiciels" :action="route('admin.parameters.referentiel.logiciels.archives')" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.parameters.referentiel.logiciels.archives')">
                @include('admin.parameters.referentiel.logiciels.partials.archives-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #referentiel-logiciels-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
