@extends('layouts.admin', [
    'title' => 'Clients',
    'titlePage' => 'Clients',
    'titlePageComplement' => 'Entreprises clientes et leur annuaire',
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.list')" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.create')"
            title="Ajouter un client" />
        <a href="{!! route('admin.clients.journal-connexions.list') !!}" class="btn btn-outline-secondary"
            title="Journal des connexions à l’extranet client">
            <i class="fa-light fa-right-to-bracket"></i> Connexions
        </a>
        <a href="{!! route('admin.clients.recherche-postes') !!}" class="btn btn-outline-secondary"
            title="Rechercher un poste dans le parc de tous les clients">
            <i class="fa-light fa-magnifying-glass"></i> Recherche postes
        </a>
        {{-- Les 4 exports Excel étaient jusqu'ici alignés en boutons individuels
             à côté des actions courantes : regroupés dans un menu pour ne pas
             noyer les 2 actions ci-dessus, les plus utilisées au quotidien. --}}
        <div class="btn-group" role="group">
            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fa-light fa-file-excel"></i> Exports
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <a class="dropdown-item" href="{!! route('admin.clients.export-temps-interventions') !!}">
                        Temps d’intervention (tous clients)
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="{!! route('admin.clients.export-situation-contrats-maintenance') !!}">
                        Situation des contrats de maintenance
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="{!! route('admin.clients.export-mensuel-contrats-maintenance') !!}">
                        Détail mensuel des contrats de maintenance
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="{!! route('admin.clients.export-postes-transversal') !!}">
                        Parc de postes (tous clients)
                    </a>
                </li>
            </ul>
        </div>
        <x-btn-archives :url="route('admin.clients.archives')">
            <x-slot:end-content>
                <span class="badge text-bg-light">{{ $clientsArchives }}</span>
            </x-slot>
        </x-btn-archives>
    </div>
@endsection

@section('content')
    <div id="clients-list-content-wrapper">
        {{-- Filtres rapides, en complément de la recherche avancée ci-dessous :
             couvrent les 2 questions les plus fréquentes sur cette liste sans
             ouvrir le formulaire de recherche avancée. --}}
        <div class="btn-group mb-3" role="group" aria-label="Filtres rapides">
            <a href="{{ route('admin.clients.list') }}"
                @class(['btn btn-sm', 'btn-primary' => ! request('s.a_renouveler') && ! request('s.sans_contrat'), 'btn-outline-secondary' => request('s.a_renouveler') || request('s.sans_contrat')])>
                Tous
            </a>
            <a href="{{ route('admin.clients.list', ['s' => ['a_renouveler' => 1]]) }}"
                @class(['btn btn-sm', 'btn-primary' => request('s.a_renouveler'), 'btn-outline-secondary' => ! request('s.a_renouveler')])>
                Contrat à renouveler
            </a>
            <a href="{{ route('admin.clients.list', ['s' => ['sans_contrat' => 1]]) }}"
                @class(['btn btn-sm', 'btn-primary' => request('s.sans_contrat'), 'btn-outline-secondary' => ! request('s.sans_contrat')])>
                Sans contrat
            </a>
        </div>

        <div class="card clients-list">
            <x-search-helpers::advanced-search :action="route('admin.clients.list')">
                @include('admin.clients.partials.list-table')
            </x-search-helpers::advanced-search>

            @if ($clients instanceof \Illuminate\Contracts\Pagination\Paginator)
                <div class="table-footer">
                    <div class="clients-list__footer-start">
                        @if ($perPageSelect && $clients->total() > min($perPageSelect))
                            <x-search-helpers::per-page-select
                                :action="route('admin.clients.list')"
                                :options="$perPageSelect"
                                :current="$perPage" />
                        @endif
                        <span>Affichage de {{ $clients->firstItem() ?? 0 }} à {{ $clients->lastItem() ?? 0 }} sur {{ $clients->total() }}</span>
                    </div>
                    <div>
                        {!! $clients->links() !!}
                    </div>
                </div>
            @endif
        </div><!-- .clients-list -->
    </div><!-- #clients-list-content-wrapper -->
@endsection

@include('search-helpers::init-features')
