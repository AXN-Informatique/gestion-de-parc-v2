{{--
    Liste des éléments télécom du client connecté (legacy
    `clt_element_telecom.php` vu depuis un compte client).

    Mêmes écarts assumés que les autres listes du portail : ni composants
    `x-search-helpers::*`, ni tri par colonne (cf. l'en-tête de
    `espace-client/postes/list.blade.php`). Le formulaire ci-dessous poste
    directement les paramètres `s[...]` du listing.

    Pas de bascule d'affichage ici, contrairement aux éléments réseau : ce modèle
    n'a ni caractéristiques ni champ chiffré à masquer.

    Variables attendues : `$elementsTelecom`, `$search`, `$client`.
--}}
@extends('layouts.espace-client', [
    'title' => 'Éléments télécom',
    'titlePage' => 'Éléments télécom',
])

@section('content')
    <form action="{{ route('espace-client.elements-telecom.list') }}" method="GET" class="card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-10">
                    <label for="recherche-libelle" class="form-label">Libellé</label>
                    <input type="text" name="s[libelle]" id="recherche-libelle" class="form-control"
                        value="{{ is_array($search) ? ($search['libelle'] ?? '') : '' }}" />
                </div><!-- .col-* -->
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-light fa-magnifying-glass"></i>
                        <span class="visually-hidden">Rechercher</span>
                    </button>
                </div><!-- .col-* -->
            </div><!-- .row -->
        </div><!-- .card-body -->
    </form>

    @include('espace-client.elements-telecom.partials.list-table')

    @if ($elementsTelecom instanceof \Illuminate\Contracts\Pagination\Paginator)
        <div class="d-flex justify-content-end">
            {!! $elementsTelecom->links() !!}
        </div>
    @endif
@endsection
