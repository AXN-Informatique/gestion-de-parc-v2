@extends('layouts.admin', [
    'title' => 'Contrats de maintenance',
    'titlePage' => 'Contrats de maintenance',
    'titlePageComplement' => 'Tous clients confondus',
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.tous-contrats-maintenance.list')" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <a href="{{ route('admin.exports.index') }}" class="btn btn-outline-secondary">
            <i class="fa-light fa-file-excel"></i> Export mensuel
        </a>
        <a href="{{ route('admin.clients.list') }}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Clients
        </a>
    </div>
@endsection

@section('content')
    <div id="tous-contrats-maintenance-list-content-wrapper">
        <div class="btn-group mb-3" role="group" aria-label="Filtres rapides">
            <a href="{{ route('admin.clients.tous-contrats-maintenance.list', array_filter(['s' => ['client_id' => $clientFiltre?->id]])) }}"
                @class(['btn btn-sm', 'btn-primary' => request('s.groupe') !== 'en_cours', 'btn-outline-secondary' => request('s.groupe') === 'en_cours'])>
                Tous
            </a>
            <a href="{{ route('admin.clients.tous-contrats-maintenance.list', ['s' => array_filter(['groupe' => 'en_cours', 'client_id' => $clientFiltre?->id])]) }}"
                @class(['btn btn-sm', 'btn-primary' => request('s.groupe') === 'en_cours', 'btn-outline-secondary' => request('s.groupe') !== 'en_cours'])>
                Actifs
            </a>
        </div>

        @if ($clientFiltre)
            <div class="mb-3">
                <span class="badge text-bg-primary fs-6 fw-normal">
                    Client : {{ $clientFiltre->raison_sociale }}
                    <a href="{{ route('admin.clients.tous-contrats-maintenance.list') }}" class="text-reset ms-1" aria-label="Retirer le filtre client" title="Retirer le filtre client"><i class="fa-light fa-xmark" aria-hidden="true"></i></a>
                </span>
            </div>
        @endif

        <x-clients.listing-card :items="$contratsMaintenance" :action="route('admin.clients.tous-contrats-maintenance.list')" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.tous-contrats-maintenance.list')">
                @if ($clientFiltre)
                    <input type="hidden" name="s[client_id]" value="{{ $clientFiltre->id }}" />
                @endif
                @if (request('s.groupe') === 'en_cours')
                    <input type="hidden" name="s[groupe]" value="en_cours" />
                @endif
                @include('admin.clients.tous-contrats-maintenance.partials.table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #tous-contrats-maintenance-list-content-wrapper -->
@endsection

@include('search-helpers::init-features')
