{{--
    Liste des procédures documentaires du client connecté (legacy `procedure.php`
    vu depuis un compte client).

    Seules les procédures marquées « visible client » y figurent : le filtre est
    porté par App\Http\Listings\EspaceClient\ProceduresListing (legacy
    `$sql_visible`). La colonne « Visible client » du legacy n'a donc pas de sens
    ici — elle vaudrait « oui » sur toutes les lignes — et n'est pas reprise.

    Mêmes écarts assumés que les autres listes du portail : ni composants
    `x-search-helpers::*`, ni tri par colonne (cf. l'en-tête de
    `espace-client/postes/list.blade.php`). Le formulaire ci-dessous poste
    directement les paramètres `s[...]` du listing.

    Variables attendues : `$procedures`, `$search`, `$client`.
--}}
@extends('layouts.espace-client', [
    'title' => 'Procédures',
    'titlePage' => 'Procédures',
    'titlePageComplement' => 'Les documents mis à votre disposition par AXN.',
])

@section('content')
    <form action="{{ route('espace-client.procedures.list') }}" method="GET" class="card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-10">
                    <label for="recherche-titre" class="form-label">Titre</label>
                    <input type="text" name="s[titre]" id="recherche-titre" class="form-control"
                        value="{{ is_array($search) ? ($search['titre'] ?? '') : '' }}" />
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

    @include('espace-client.procedures.partials.list-table')

    @if ($procedures instanceof \Illuminate\Contracts\Pagination\Paginator)
        <div class="d-flex justify-content-end">
            {!! $procedures->links() !!}
        </div>
    @endif
@endsection
