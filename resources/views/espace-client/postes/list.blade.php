{{--
    Liste des postes du client connecté (legacy `clt_poste_lst.php` vu depuis un
    compte client).

    Mêmes écarts assumés que la liste des demandes d'intervention (Lot 1) :
     - pas de composants `x-search-helpers::*` (recherche avancée dépliante, tri
       par colonne, sélecteur de pagination) : ils reposent sur le bundle JS du
       back-office (jQuery, Bootstrap Collapse, `sortableTableColumns`) que le
       layout du portail ne charge pas. Le formulaire ci-dessous poste directement
       les mêmes paramètres `s[...]` que la recherche avancée, sans JavaScript ;
     - pas de tri par colonne : la liste part triée par nom croissant
       (`defaultSortParams()` du listing), comme le legacy.

    Variables attendues : `$postes`, `$search`, `$client`, `$sites`, `$services`,
    `$systemesExploitation`, `$peutExporter`.
--}}
@extends('layouts.espace-client', [
    'title' => 'Postes',
    'titlePage' => 'Postes informatiques',
])

@section('context-zone')
    {{-- Export réservé à l'administrateur client, comme le legacy
         (`if ($Log_ClientADM != 0)`). Le contrôleur revérifie le profil. --}}
    @if ($peutExporter)
        <a href="{!! route('espace-client.postes.export', request()->query()) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-file-excel"></i> Exporter
        </a>
    @endif
@endsection

@section('content')
    <form action="{{ route('espace-client.postes.list') }}" method="GET" class="card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="recherche-nom" class="form-label">Nom du poste</label>
                    <input type="text" name="s[nom]" id="recherche-nom" class="form-control"
                        value="{{ is_array($search) ? ($search['nom'] ?? '') : '' }}" />
                </div><!-- .col-* -->
                <div class="col-md-2">
                    <label for="recherche-numero-serie" class="form-label">N° de série</label>
                    <input type="text" name="s[numero_serie]" id="recherche-numero-serie" class="form-control"
                        value="{{ is_array($search) ? ($search['numero_serie'] ?? '') : '' }}" />
                </div><!-- .col-* -->
                <div class="col-md-2">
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
                <div class="col-md-2">
                    <label for="recherche-service" class="form-label">Service</label>
                    <select name="s[service_id]" id="recherche-service" class="form-select">
                        <option value="">Tous</option>
                        @foreach ($services as $serviceId => $serviceNom)
                            <option value="{{ $serviceId }}"
                                @selected(is_array($search) && ($search['service_id'] ?? '') == $serviceId)>
                                {{ $serviceNom }}
                            </option>
                        @endforeach
                    </select>
                </div><!-- .col-* -->
                <div class="col-md-2">
                    <label for="recherche-os" class="form-label">Système</label>
                    <select name="s[os_id]" id="recherche-os" class="form-select">
                        <option value="">Tous</option>
                        @foreach ($systemesExploitation as $osId => $osLibelle)
                            <option value="{{ $osId }}"
                                @selected(is_array($search) && ($search['os_id'] ?? '') == $osId)>
                                {{ $osLibelle }}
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

    @include('espace-client.postes.partials.list-table')

    @if ($postes instanceof \Illuminate\Contracts\Pagination\Paginator)
        <div class="d-flex justify-content-end">
            {!! $postes->links() !!}
        </div>
    @endif
@endsection
