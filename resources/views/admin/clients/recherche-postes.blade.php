@extends('layouts.admin', [
    'title' => 'Recherche de postes',
    'titlePage' => 'Recherche de postes',
    'titlePageComplement' => 'Tous clients confondus',
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <a href="{!! route('admin.clients.recherche-postes') !!}" class="btn btn-outline-secondary"
            title="Vider tous les critères de recherche">
            <i class="fa-light fa-arrow-rotate-left"></i> Réinitialiser
        </a>
        <a href="{!! route('admin.clients.list') !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour aux clients
        </a>
    </div>
@endsection

@section('content')
    <div id="clients-recherche-postes-content-wrapper">
        {{-- Les critères sont la raison d'être de cet écran : contrairement aux
             autres listings, la ligne de recherche avancée n'est pas repliable. --}}
        <x-clients.listing-card :items="$postes" :action="route('admin.clients.recherche-postes')" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.recherche-postes')">
                @include('admin.clients.partials.recherche-postes-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #clients-recherche-postes-content-wrapper -->
@endsection

@include('search-helpers::init-features')
