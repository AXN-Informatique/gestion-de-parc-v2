@extends('layouts.admin', [
    'title' => 'Modèles de postes archivés',
    'titlePage' => 'Modèles de postes archivés',
    'titlePageComplement' => 'Modèles retirés de la saisie, restaurables à tout moment',
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.parameters.referentiel.modeles-postes.archives')" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.parameters.referentiel.modeles-postes.list', session('referentiel-modeles-postes-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="referentiel-modeles-postes-archives-content-wrapper">
        <x-clients.listing-card :items="$modelesPostes" :action="route('admin.parameters.referentiel.modeles-postes.archives')" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.parameters.referentiel.modeles-postes.archives')">
                @include('admin.parameters.referentiel.modeles-postes.partials.archives-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #referentiel-modeles-postes-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
