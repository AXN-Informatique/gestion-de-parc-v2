@extends('layouts.admin', [
    'title' => 'Demandes d’intervention',
    'titlePage' => 'Demandes d’intervention',
    'titlePageComplement' => 'Tous clients confondus',
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.toutes-demandes-interventions.list')" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-archives :url="route('admin.clients.toutes-demandes-interventions.archives')">
            <x-slot:end-content>
                <span class="badge text-bg-light">{{ $demandesArchivees }}</span>
            </x-slot>
        </x-btn-archives>
        <a href="{{ route('admin.clients.list') }}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Clients
        </a>
    </div>
@endsection

@section('content')
    <div id="toutes-demandes-interventions-list-content-wrapper">
        <div class="btn-group mb-3" role="group" aria-label="Filtres rapides">
            <a href="{{ route('admin.clients.toutes-demandes-interventions.list') }}"
                @class(['btn btn-sm', 'btn-primary' => ! request('s.groupe'), 'btn-outline-secondary' => request('s.groupe')])>
                Toutes
            </a>
            <a href="{{ route('admin.clients.toutes-demandes-interventions.list', ['s' => ['groupe' => 'en_cours']]) }}"
                @class(['btn btn-sm', 'btn-primary' => request('s.groupe') === 'en_cours', 'btn-outline-secondary' => request('s.groupe') !== 'en_cours'])>
                En cours
            </a>
            <a href="{{ route('admin.clients.toutes-demandes-interventions.list', ['s' => ['groupe' => 'terminees']]) }}"
                @class(['btn btn-sm', 'btn-primary' => request('s.groupe') === 'terminees', 'btn-outline-secondary' => request('s.groupe') !== 'terminees'])>
                Terminées
            </a>
        </div>

        @if ($clientFiltre)
            <div class="mb-3">
                <span class="badge text-bg-primary fs-6 fw-normal">
                    Client : {{ $clientFiltre->raison_sociale }}
                    <a href="{{ route('admin.clients.toutes-demandes-interventions.list') }}" class="text-reset ms-1" aria-label="Retirer le filtre client" title="Retirer le filtre client"><i class="fa-light fa-xmark" aria-hidden="true"></i></a>
                </span>
            </div>
        @endif

        <x-clients.listing-card :items="$demandes" :action="route('admin.clients.toutes-demandes-interventions.list')" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.toutes-demandes-interventions.list')">
                @if ($clientFiltre)
                    <input type="hidden" name="s[client_id]" value="{{ $clientFiltre->id }}" />
                @endif
                @include('admin.clients.toutes-demandes-interventions.partials.table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #toutes-demandes-interventions-list-content-wrapper -->
@endsection

@include('search-helpers::init-features')
