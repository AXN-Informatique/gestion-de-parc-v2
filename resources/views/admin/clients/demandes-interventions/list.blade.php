@extends('layouts.admin', [
    'title' => 'Demandes d’intervention',
    'titlePage' => 'Demandes d’intervention',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.demandes-interventions.list', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.demandes-interventions.create', $client)"
            title="Ajouter une demande" />
        <a href="{!! route('admin.clients.edit', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <div id="demandes-interventions-list-content-wrapper">
        {{-- Filtres rapides par groupe d'état, en complément du filtre par état
             précis de la recherche avancée ci-dessous (les deux coexistent). --}}
        <div class="btn-group mb-3" role="group" aria-label="Filtres rapides">
            <a href="{{ route('admin.clients.demandes-interventions.list', $client) }}"
                @class(['btn btn-sm', 'btn-primary' => ! request('s.groupe'), 'btn-outline-secondary' => request('s.groupe')])>
                Toutes
            </a>
            <a href="{{ route('admin.clients.demandes-interventions.list', [$client, 's' => ['groupe' => 'en_cours']]) }}"
                @class(['btn btn-sm', 'btn-primary' => request('s.groupe') === 'en_cours', 'btn-outline-secondary' => request('s.groupe') !== 'en_cours'])>
                En cours
            </a>
            <a href="{{ route('admin.clients.demandes-interventions.list', [$client, 's' => ['groupe' => 'terminees']]) }}"
                @class(['btn btn-sm', 'btn-primary' => request('s.groupe') === 'terminees', 'btn-outline-secondary' => request('s.groupe') !== 'terminees'])>
                Terminées
            </a>
        </div>

        <x-search-helpers::advanced-search :action="route('admin.clients.demandes-interventions.list', $client)">
            @include('admin.clients.demandes-interventions.partials.list-table')
        </x-search-helpers::advanced-search>

        @if ($demandes instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $demandes->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.clients.demandes-interventions.list', $client)"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $demandes->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #demandes-interventions-list-content-wrapper -->
@endsection

@include('search-helpers::init-features')
