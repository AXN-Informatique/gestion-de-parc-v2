@extends('layouts.admin', [
    'title' => 'Tableau de bord',
    'titleTag' => 'Tableau de bord',
    'titlePage' => 'Tableau de bord',
    'titlePageComplement' => 'Bienvenue sur l’interface de gestion du site Web',
    'breadcrumbs' => false,
])
@section('content')

    <a id="notifications" class="anchor"></a>
    <x-axn-announcements-alerts />

    @can('manage clients')
        <div class="row mb-3 g-3">
            <div class="col-md-3">
                <div class="card h-100 position-relative @if ($nombreDemandesSansEtat > 0) border-warning @endif">
                    <div class="card-body">
                        <div class="fs-3 fw-semibold font-monospace">{{ $nombreDemandesSansEtat }}</div>
                        <div class="text-body-secondary">demande(s) d'intervention sans état, tous clients confondus</div>
                        <a href="#attention" class="stretched-link" aria-label="Voir les demandes sans état"></a>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card h-100 position-relative @if ($nombreContratsARenouveler > 0) border-warning @endif">
                    <div class="card-body">
                        <div class="fs-3 fw-semibold font-monospace">{{ $nombreContratsARenouveler }}</div>
                        <div class="text-body-secondary">contrat(s) de maintenance expirant sous 30 jours</div>
                        <a href="#attention" class="stretched-link" aria-label="Voir les contrats à renouveler"></a>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card h-100 @if ($nombreLicencesEnDepassement > 0) border-danger @endif">
                    <div class="card-body">
                        <div class="fs-3 fw-semibold font-monospace">{{ $nombreLicencesEnDepassement }}</div>
                        <div class="text-body-secondary">licence(s) logicielle(s) en dépassement, tous clients confondus</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card h-100 position-relative @if ($nombrePostesGarantieBientotExpiree > 0) border-warning @endif">
                    <div class="card-body">
                        <div class="fs-3 fw-semibold font-monospace">{{ $nombrePostesGarantieBientotExpiree }}</div>
                        <div class="text-body-secondary">poste(s) actif(s) en fin de garantie sous 30 jours</div>
                        <a href="{{ route('admin.clients.recherche-postes') }}" class="stretched-link"
                            aria-label="Rechercher les postes en fin de garantie"></a>
                    </div>
                </div>
            </div>
        </div><!-- .row -->

        @if ($demandesNecessitantAttention->isNotEmpty() || $contratsAEcheance->isNotEmpty())
            <a id="attention" class="anchor"></a>
            <div class="card mb-3">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="card-title">Nécessite votre attention</span>
                    <span class="text-body-secondary small">{{ $demandesNecessitantAttention->count() + $contratsAEcheance->count() }} élément(s)</span>
                </div>
                <ul class="list-group list-group-flush">
                    @foreach ($demandesNecessitantAttention as $demande)
                        <li class="list-group-item d-flex align-items-center gap-3">
                            <span class="badge text-bg-danger">{{ $demande->etat_id ? 'Ancienne' : 'Sans état' }}</span>
                            <div class="flex-grow-1">
                                <div class="fw-semibold">{{ $demande->titre ?: 'Demande sans titre' }}</div>
                                <div class="text-body-secondary small">{{ $demande->client?->raison_sociale }}</div>
                            </div>
                            <a href="{{ route('admin.clients.demandes-interventions.edit', [$demande->client, $demande]) }}"
                                class="btn btn-outline-secondary btn-sm">Traiter</a>
                        </li>
                    @endforeach
                    @foreach ($contratsAEcheance as $contrat)
                        <li class="list-group-item d-flex align-items-center gap-3">
                            <span class="badge text-bg-warning">Échéance</span>
                            <div class="flex-grow-1">
                                <div class="fw-semibold">{{ $contrat->intitule ?: $contrat->numero_contrat }}</div>
                                <div class="text-body-secondary small">
                                    {{ $contrat->client?->raison_sociale }} — expire le {{ $contrat->date_fin->format('d/m/Y') }}
                                </div>
                            </div>
                            <a href="{{ route('admin.clients.contrats-maintenance.edit', [$contrat->client, $contrat]) }}"
                                class="btn btn-outline-secondary btn-sm">Voir</a>
                        </li>
                    @endforeach
                </ul>
            </div><!-- .card -->
        @endif

        <div class="row mb-3 g-3">
            <div class="col-lg-8">
                <div class="card h-100">
                    <div class="card-header">
                        <span class="card-title">Activité récente</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover bg-white border mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Client</th>
                                    <th scope="col">Objet</th>
                                    <th scope="col">État</th>
                                    <th scope="col">Créée le</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($demandesRecentes as $demande)
                                    <tr>
                                        <td class="fw-semibold">{{ $demande->client?->raison_sociale }}</td>
                                        <td>{{ $demande->titre ?: $demande->objet }}</td>
                                        <td>
                                            @if ($demande->etat)
                                                <span class="badge text-bg-secondary">{{ $demande->etat->libelle }}</span>
                                            @else
                                                <span class="badge text-bg-danger">Sans état</span>
                                            @endif
                                        </td>
                                        <td class="text-nowrap font-monospace">{{ $demande->created_at?->format('d/m/Y') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-body-secondary">Aucune demande récente.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header">
                        <span class="card-title">Échéances contrats</span>
                    </div>
                    <ul class="list-group list-group-flush">
                        @forelse ($contratsAEcheance as $contrat)
                            <li class="list-group-item d-flex align-items-center justify-content-between">
                                <span class="fw-semibold">{{ $contrat->client?->raison_sociale }}</span>
                                <span class="badge text-bg-warning">{{ $contrat->date_fin->format('d/m/Y') }}</span>
                            </li>
                        @empty
                            <li class="list-group-item text-body-secondary">Aucune échéance sous 30 jours.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div><!-- .row -->
    @endcan

    <x-app-informations-cards />

@endsection
