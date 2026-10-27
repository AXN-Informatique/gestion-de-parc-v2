{{--
    Liste des demandes d'intervention du client connecté (legacy `clt_tache.php`
    vu depuis un compte client).

    Adaptée de `admin.clients.demandes-interventions.list`, pas incluse depuis
    elle : les URL n'ont pas de `{client}`, les colonnes et les actions diffèrent.

    Deux écarts assumés avec l'écran AXN :
     - les composants `x-search-helpers::*` (recherche avancée dépliante, tri par
       colonne, sélecteur de pagination) ne sont pas repris : ils reposent sur le
       bundle JS du back-office (jQuery, Bootstrap Collapse/Tooltip,
       `sortableTableColumns`), que le layout du portail ne charge pas. Le
       formulaire de recherche ci-dessous poste directement les mêmes paramètres
       (`s[...]`) que la recherche avancée, en clair et sans JavaScript ;
     - pas de tri par colonne : la liste part triée par date de demande
       décroissante (defaultSortParams du listing), ce que faisait déjà le
       legacy côté client.
--}}
@extends('layouts.espace-client', [
    'title' => 'Demandes d’intervention',
    'titlePage' => 'Demandes d’intervention',
])

@section('context-zone')
    <x-btn-create
        :url="route('espace-client.demandes-interventions.create')"
        text="Nouvelle demande" />
@endsection

@section('content')
    <form action="{{ route('espace-client.demandes-interventions.list') }}" method="GET" class="card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="recherche-titre" class="form-label">Titre ou n° d’affaire</label>
                    <input type="text" name="s[titre]" id="recherche-titre" class="form-control"
                        value="{{ is_array($search) ? ($search['titre'] ?? '') : '' }}" />
                </div><!-- .col-* -->
                <div class="col-md-3">
                    <label for="recherche-description" class="form-label">Description</label>
                    <input type="text" name="s[description]" id="recherche-description" class="form-control"
                        value="{{ is_array($search) ? ($search['description'] ?? '') : '' }}" />
                </div><!-- .col-* -->
                <div class="col-md-3">
                    <label for="recherche-compte-rendu" class="form-label">Compte-rendu</label>
                    <input type="text" name="s[compte_rendu]" id="recherche-compte-rendu" class="form-control"
                        value="{{ is_array($search) ? ($search['compte_rendu'] ?? '') : '' }}" />
                </div><!-- .col-* -->
                <div class="col-md-2">
                    <label for="recherche-etat" class="form-label">État</label>
                    <select name="s[etat_id]" id="recherche-etat" class="form-select">
                        <option value="">Tous les états</option>
                        @foreach ($etats as $etatId => $etatLibelle)
                            <option value="{{ $etatId }}"
                                @selected(is_array($search) && ($search['etat_id'] ?? '') == $etatId)>
                                {{ $etatLibelle }}
                            </option>
                        @endforeach
                    </select>
                </div><!-- .col-* -->
                <div class="col-md-1 d-grid">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-light fa-magnifying-glass"></i>
                        <span class="visually-hidden">Rechercher</span>
                    </button>
                </div><!-- .col-* -->
            </div><!-- .row -->
        </div><!-- .card-body -->
    </form>

    @include('espace-client.demandes-interventions.partials.list-table')

    @if ($demandes instanceof \Illuminate\Contracts\Pagination\Paginator)
        <div class="d-flex justify-content-end">
            {!! $demandes->links() !!}
        </div>
    @endif
@endsection
