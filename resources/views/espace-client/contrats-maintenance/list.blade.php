{{--
    Liste des contrats de maintenance du client connecté.

    **Écran sans équivalent legacy** : `tache_lst.php` est atteint avec un `id_cm`
    déjà connu, depuis un lien externe hors périmètre self-service. La liste est
    ajoutée pour rendre la fiche atteignable depuis le portail et rester homogène
    avec les autres domaines (toujours un couple liste+fiche) — écart d'UX assumé.

    Mêmes écarts assumés que les autres listes du portail : ni composants
    `x-search-helpers::*`, ni tri par colonne (cf. l'en-tête de
    `espace-client/postes/list.blade.php`). Le formulaire ci-dessous poste
    directement les paramètres `s[...]` du listing.

    Variables attendues : `$contratsMaintenance`, `$search`, `$client`.
--}}
@extends('layouts.espace-client', [
    'title' => 'Contrats de maintenance',
    'titlePage' => 'Contrats de maintenance',
    'titlePageComplement' => 'Le suivi mensuel du solde de vos contrats.',
])

@section('content')
    <form action="{{ route('espace-client.contrats-maintenance.list') }}" method="GET" class="card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label for="recherche-numero-contrat" class="form-label">N° de contrat</label>
                    <input type="text" name="s[numero_contrat]" id="recherche-numero-contrat" class="form-control"
                        value="{{ is_array($search) ? ($search['numero_contrat'] ?? '') : '' }}" />
                </div><!-- .col-* -->
                <div class="col-md-5">
                    <label for="recherche-intitule" class="form-label">Intitulé</label>
                    <input type="text" name="s[intitule]" id="recherche-intitule" class="form-control"
                        value="{{ is_array($search) ? ($search['intitule'] ?? '') : '' }}" />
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

    @include('espace-client.contrats-maintenance.partials.list-table')

    @if ($contratsMaintenance instanceof \Illuminate\Contracts\Pagination\Paginator)
        <div class="d-flex justify-content-end">
            {!! $contratsMaintenance->links() !!}
        </div>
    @endif
@endsection
