{{--
    Liste des comptes-rendus d'intervention d'une demande, côté portail client —
    **lecture seule** (ni ajout ni modification : la saisie d'un compte-rendu est
    réservée aux intervenants AXN, comme dans le legacy).

    Mêmes écarts que la liste des demandes vis-à-vis de l'écran AXN : pas de
    composants `x-search-helpers::*` (ils dépendent du bundle JS du back-office),
    remplacés par un formulaire de recherche en clair postant les mêmes
    paramètres `s[...]`, et pas de tri par colonne — le tri par défaut du listing
    (n° de séquence croissant) est l'ordre chronologique des interventions.
--}}
@extends('layouts.espace-client', [
    'title' => 'Comptes-rendus d’intervention',
    'titlePage' => 'Comptes-rendus d’intervention',
    'titlePageComplement' => 'Demande n° '.$demande->numero_ticket_client.($demande->titre ? ' — '.e($demande->titre) : ''),
])

@section('context-zone')
    <x-btn-back-list
        :url="route('espace-client.demandes-interventions.edit', $demande)"
        text="Retour à la demande" />
@endsection

@section('content')
    <form action="{{ route('espace-client.demandes-interventions.interventions.list', $demande) }}" method="GET"
        class="card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label for="recherche-sujet" class="form-label">Sujet</label>
                    <input type="text" name="s[sujet]" id="recherche-sujet" class="form-control"
                        value="{{ is_array($search) ? ($search['sujet'] ?? '') : '' }}" />
                </div><!-- .col-* -->
                <div class="col-md-5">
                    <label for="recherche-compte-rendu" class="form-label">Compte-rendu</label>
                    <input type="text" name="s[compte_rendu]" id="recherche-compte-rendu" class="form-control"
                        value="{{ is_array($search) ? ($search['compte_rendu'] ?? '') : '' }}" />
                </div><!-- .col-* -->
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-light fa-magnifying-glass"></i> Rechercher
                    </button>
                </div><!-- .col-* -->
            </div><!-- .row -->
        </div><!-- .card-body -->
    </form>

    <div class="table-responsive">
        <table class="table table-hover bg-white border">
            <thead>
                <tr class="text-nowrap">
                    <th scope="col">N°</th>
                    <th scope="col">Réalisée le</th>
                    <th scope="col">Sujet</th>
                    <th scope="col">Objet de compte-rendu</th>
                    <th scope="col">Compte-rendu</th>
                    <th scope="col">Temps passé</th>
                    <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody class="align-middle">
                @forelse ($interventions as $intervention)
                    <tr>
                        <td>{{ $intervention->numero_sequence }}</td>
                        <td class="text-nowrap">{{ $intervention->date_realisation?->format('d/m/Y') ?: '—' }}</td>
                        <td>{{ $intervention->sujet ?: '—' }}</td>
                        <td>{{ $intervention->objetCompteRendu?->libelle ?: '—' }}</td>
                        <td>
                            <a href="{!! route('espace-client.demandes-interventions.interventions.show', [$demande, $intervention]) !!}">
                                {{ Str::limit((string) $intervention->compte_rendu, 80) ?: 'Voir le compte-rendu' }}
                            </a>
                        </td>
                        <td class="text-nowrap">{{ duree_heures_minutes($intervention->dureeTotaleMinutes()) }}</td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <x-btn-show
                                    :url="route('espace-client.demandes-interventions.interventions.show', [$demande, $intervention])"
                                    title="Consulter ce compte-rendu" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-body-secondary">
                            Aucun compte-rendu pour cette demande.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div><!-- .table-responsive -->

    @if ($interventions instanceof \Illuminate\Contracts\Pagination\Paginator)
        <div class="d-flex justify-content-end">
            {!! $interventions->links() !!}
        </div>
    @endif
@endsection
