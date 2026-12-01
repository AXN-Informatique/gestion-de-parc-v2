@extends('layouts.admin', [
    'title' => 'Archives : '.$parametre->libellePluriel(),
    'titlePage' => 'Archives : '.$parametre->libellePluriel(),
    'titlePageComplement' => 'Éléments retirés de la saisie, restaurables à tout moment',
])

@section('context-zone-first')
    <x-search-helpers::simple-search
        :action="route('admin.parameters.referentiel.parametres-simples.archives', $parametre)"
        without-advanced-search />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.parameters.referentiel.parametres-simples.list', ['parametre' => $parametre, ...session('referentiel-'.$parametre->value.'-qs', [])])" />
    </div>
@endsection

@section('content')
    <div id="parametre-simple-archives-content-wrapper">
        <x-clients.listing-card :items="$elements" :action="route('admin.parameters.referentiel.parametres-simples.archives', $parametre)" :per-page-select="$perPageSelect" :per-page="$perPage">
            @include('admin.parameters.referentiel.parametres-simples.partials.archives-table')
        </x-clients.listing-card>
    </div><!-- #parametre-simple-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
