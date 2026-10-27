{{--
    Liste des imprimantes du client connecté (legacy `clt_imprimante.php` vu
    depuis un compte client).

    Mêmes écarts assumés que les autres listes du portail : ni composants
    `x-search-helpers::*`, ni tri par colonne (cf. l'en-tête de
    `espace-client/postes/list.blade.php`). Le formulaire ci-dessous poste
    directement les paramètres `s[...]` du listing.

    Le champ « Commentaires » de l'écran AXN n'apparaît pas : il est réservé aux
    intervenants et n'est pas transmis à cette vue.

    Variables attendues : `$imprimantes`, `$search`, `$client`, `$sites`.
--}}
@extends('layouts.espace-client', [
    'title' => 'Imprimantes',
    'titlePage' => 'Imprimantes',
])

@section('content')
    <form action="{{ route('espace-client.imprimantes.list') }}" method="GET" class="card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="recherche-nom" class="form-label">Nom de l’imprimante</label>
                    <input type="text" name="s[nom]" id="recherche-nom" class="form-control"
                        value="{{ is_array($search) ? ($search['nom'] ?? '') : '' }}" />
                </div><!-- .col-* -->
                <div class="col-md-4">
                    <label for="recherche-numero-serie" class="form-label">N° de série</label>
                    <input type="text" name="s[numero_serie]" id="recherche-numero-serie" class="form-control"
                        value="{{ is_array($search) ? ($search['numero_serie'] ?? '') : '' }}" />
                </div><!-- .col-* -->
                <div class="col-md-3">
                    <label for="recherche-site" class="form-label">Site</label>
                    <select name="s[site_id]" id="recherche-site" class="form-select">
                        <option value="">Tous</option>
                        @foreach ($sites as $siteId => $siteNom)
                            <option value="{{ $siteId }}"
                                @selected(is_array($search) && ($search['site_id'] ?? '') == $siteId)>
                                {{ $siteNom }}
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

    @include('espace-client.imprimantes.partials.list-table')

    @if ($imprimantes instanceof \Illuminate\Contracts\Pagination\Paginator)
        <div class="d-flex justify-content-end">
            {!! $imprimantes->links() !!}
        </div>
    @endif
@endsection
