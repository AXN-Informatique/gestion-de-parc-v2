{{--
    Liste des éléments réseau du client connecté (legacy `clt_element_reseau.php`
    vu depuis un compte client).

    Mêmes écarts assumés que les autres listes du portail : ni composants
    `x-search-helpers::*`, ni tri par colonne (cf. l'en-tête de
    `espace-client/postes/list.blade.php`). Le formulaire ci-dessous poste
    directement les paramètres `s[...]` du listing.

    La colonne « Caractéristiques » est masquée par défaut, comme le legacy
    (`?liste_masque`, affichage en `***************`). La bascule est un simple
    lien qui ajoute/retire `?caracteristiques=visible` : pas de JavaScript, et pas
    de persistance — le legacy n'en avait pas non plus.

    Variables attendues : `$elementsReseau`, `$search`, `$client`,
    `$caracteristiquesVisibles`, `$parametreCaracteristiquesVisibles`.
--}}
@extends('layouts.espace-client', [
    'title' => 'Éléments réseau',
    'titlePage' => 'Éléments réseau',
])

@php
    // Bascule d'affichage : on repart de la requête courante pour conserver les
    // critères de recherche et la page en cours.
    $parametresBascule = request()->query();

    if ($caracteristiquesVisibles) {
        unset($parametresBascule['caracteristiques']);
    } else {
        $parametresBascule['caracteristiques'] = $parametreCaracteristiquesVisibles;
    }
@endphp

@section('context-zone')
    <a href="{!! route('espace-client.elements-reseau.list', $parametresBascule) !!}" class="btn btn-outline-secondary">
        @if ($caracteristiquesVisibles)
            <i class="fa-light fa-eye-slash"></i> Masquer les caractéristiques
        @else
            <i class="fa-light fa-eye"></i> Afficher les caractéristiques
        @endif
    </a>
@endsection

@section('content')
    <form action="{{ route('espace-client.elements-reseau.list') }}" method="GET" class="card mb-4">
        <div class="card-body">
            {{-- La bascule est portée dans le formulaire pour ne pas être perdue
                 à la soumission d'une nouvelle recherche. --}}
            @if ($caracteristiquesVisibles)
                <input type="hidden" name="caracteristiques" value="{{ $parametreCaracteristiquesVisibles }}" />
            @endif

            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label for="recherche-libelle" class="form-label">Libellé</label>
                    <input type="text" name="s[libelle]" id="recherche-libelle" class="form-control"
                        value="{{ is_array($search) ? ($search['libelle'] ?? '') : '' }}" />
                </div><!-- .col-* -->
                <div class="col-md-5">
                    <label for="recherche-adresse-ip" class="form-label">Adresse IP</label>
                    <input type="text" name="s[adresse_ip]" id="recherche-adresse-ip" class="form-control"
                        value="{{ is_array($search) ? ($search['adresse_ip'] ?? '') : '' }}" />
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

    @include('espace-client.elements-reseau.partials.list-table')

    @if ($elementsReseau instanceof \Illuminate\Contracts\Pagination\Paginator)
        <div class="d-flex justify-content-end">
            {!! $elementsReseau->links() !!}
        </div>
    @endif
@endsection
