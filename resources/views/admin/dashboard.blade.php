@extends('layouts.admin', [
    'title' => 'Tableau de bord',
    'titleTag' => 'Tableau de bord',
    'titlePage' => 'Tableau de bord',
    'titlePageComplement' => 'Bienvenue sur l’interface de gestion du site Web',
    'breadcrumbs' => false,
])

@php
    $totalRepartitionDemandes = array_sum(array_column($repartitionDemandesParEtat, 'value'));
@endphp

@section('content')

    <a id="notifications" class="anchor"></a>
    <x-axn-announcements-alerts />

    @can('manage clients')
        {{-- Bandeau d'indicateurs : valeurs réelles, tous clients confondus --}}
        <div class="card kpi-strip mb-3">
            @include('admin.partials.kpi-strip-item', [
                'label' => 'Demandes sans état',
                'value' => $nombreDemandesSansEtat,
                'icon' => 'clipboard-list-check',
                'description' => 'Tous clients confondus',
                'tone' => $nombreDemandesSansEtat > 0 ? 'warning' : null,
                'status' => $nombreDemandesSansEtat > 0
                    ? ['label' => 'À traiter', 'tone' => 'warning']
                    : ['label' => 'À jour', 'tone' => 'success'],
                'footnote' => $nombreDemandesCreeesSur7Jours.' créée(s) sur 7 j., tous états',
                'href' => '#attention',
                'hrefLabel' => 'Voir les demandes sans état',
            ])
            @include('admin.partials.kpi-strip-item', [
                'label' => 'Contrats à renouveler',
                'value' => $nombreContratsARenouveler,
                'icon' => 'file-contract',
                'description' => 'Maintenance, échéance sous 30 jours',
                'tone' => $nombreContratsARenouveler > 0 ? 'warning' : null,
                'status' => $nombreContratsARenouveler > 0
                    ? ['label' => 'Échéance proche', 'tone' => 'warning']
                    : ['label' => 'Aucune échéance', 'tone' => 'success'],
                'href' => '#attention',
                'hrefLabel' => 'Voir les contrats à renouveler',
            ])
            @include('admin.partials.kpi-strip-item', [
                'label' => 'Licences en dépassement',
                'value' => $nombreLicencesEnDepassement,
                'icon' => 'compact-disc',
                'description' => 'Logiciels, tous clients confondus',
                'tone' => $nombreLicencesEnDepassement > 0 ? 'danger' : null,
                'status' => $nombreLicencesEnDepassement > 0
                    ? ['label' => 'Dépassement', 'tone' => 'danger']
                    : ['label' => 'Conforme', 'tone' => 'success'],
            ])
            @include('admin.partials.kpi-strip-item', [
                'label' => 'Postes en fin de garantie',
                'value' => $nombrePostesGarantieBientotExpiree,
                'icon' => 'desktop',
                'description' => 'Postes actifs, échéance sous 30 jours',
                'tone' => $nombrePostesGarantieBientotExpiree > 0 ? 'warning' : null,
                'status' => $nombrePostesGarantieBientotExpiree > 0
                    ? ['label' => 'À anticiper', 'tone' => 'warning']
                    : ['label' => 'Aucun', 'tone' => 'success'],
                'href' => route('admin.clients.recherche-postes'),
                'hrefLabel' => 'Rechercher les postes en fin de garantie',
            ])
        </div>

        {{-- Ligne 2 : ce qui demande une action, et les échéances --}}
        <div class="row g-3 mb-3">
            <div class="col-lg-7">
                <a id="attention" class="anchor"></a>
                <div class="card h-100">
                    <div class="card-header card-section-header">
                        <h2 class="card-title h5 mb-0">Nécessite votre attention</h2>
                        <span class="card-meta">
                            {{ $demandesNecessitantAttention->count() + $contratsAEcheance->count() }} élément(s)
                        </span>
                    </div>
                    @if ($demandesNecessitantAttention->isEmpty() && $contratsAEcheance->isEmpty())
                        <div class="card-body text-body-secondary">Rien à traiter pour le moment.</div>
                    @else
                        <ul class="list-group list-group-flush">
                            @foreach ($demandesNecessitantAttention as $demande)
                                <li class="list-group-item d-flex align-items-center gap-3">
                                    <span class="status-dot status-dot--danger text-nowrap">
                                        {{ $demande->etat_id ? 'Ancienne' : 'Sans état' }}
                                    </span>
                                    <div class="flex-grow-1 overflow-hidden">
                                        <div class="fw-semibold text-truncate">{{ $demande->titre ?: 'Demande sans titre' }}</div>
                                        <div class="small text-body-secondary text-truncate">{{ $demande->client?->raison_sociale }}</div>
                                    </div>
                                    <a href="{{ route('admin.clients.demandes-interventions.edit', [$demande->client, $demande]) }}"
                                        class="btn btn-outline-primary btn-sm flex-shrink-0">Traiter</a>
                                </li>
                            @endforeach
                            @foreach ($contratsAEcheance as $contrat)
                                <li class="list-group-item d-flex align-items-center gap-3">
                                    <span class="status-dot status-dot--warning text-nowrap">Échéance</span>
                                    <div class="flex-grow-1 overflow-hidden">
                                        <div class="fw-semibold text-truncate">{{ $contrat->intitule ?: $contrat->numero_contrat }}</div>
                                        <div class="small text-body-secondary text-truncate">
                                            {{ $contrat->client?->raison_sociale }} — expire le {{ $contrat->date_fin->isoFormat('L') }}
                                        </div>
                                    </div>
                                    <a href="{{ route('admin.clients.contrats-maintenance.edit', [$contrat->client, $contrat]) }}"
                                        class="btn btn-outline-secondary btn-sm flex-shrink-0">Voir</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-header card-section-header">
                        <h2 class="card-title h5 mb-0">Échéances contrats</h2>
                        <span class="card-meta">Sous 30 jours</span>
                    </div>
                    <ul class="list-group list-group-flush">
                        @forelse ($contratsAEcheance as $contrat)
                            <li class="list-group-item d-flex align-items-center justify-content-between gap-2">
                                <span class="fw-semibold text-truncate">{{ $contrat->client?->raison_sociale }}</span>
                                <span class="status-dot status-dot--warning text-nowrap">
                                    {{ $contrat->date_fin->isoFormat('L') }}
                                </span>
                            </li>
                        @empty
                            <li class="list-group-item text-body-secondary">Aucune échéance sous 30 jours.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>

        {{-- Ligne 3 : activité récente (large), répartition par état --}}
        <div class="row g-3 mb-3">
            <div class="col-lg-8">
                <div class="card h-100">
                    <div class="card-header card-section-header">
                        <h2 class="card-title h5 mb-0">Activité récente</h2>
                        <span class="card-meta">Dernières demandes d’intervention</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Client</th>
                                    <th scope="col">Objet</th>
                                    <th scope="col">État</th>
                                    <th scope="col" class="text-end">Créée le</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($demandesRecentes as $demande)
                                    <tr>
                                        <td class="fw-semibold text-nowrap">{{ $demande->client?->raison_sociale }}</td>
                                        <td>
                                            @if ($demande->client)
                                                <a href="{{ route('admin.clients.demandes-interventions.edit', [$demande->client, $demande]) }}"
                                                    class="table-title">{{ $demande->titre ?: $demande->objet }}</a>
                                            @else
                                                {{ $demande->titre ?: $demande->objet }}
                                            @endif
                                        </td>
                                        <td class="text-nowrap">
                                            @if ($demande->etat)
                                                <span class="status-dot">{{ $demande->etat->libelle }}</span>
                                            @else
                                                <span class="status-dot status-dot--danger">Sans état</span>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">{{ $demande->created_at?->isoFormat('L') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-body-secondary py-4">Aucune demande récente.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header card-section-header">
                        <h2 class="card-title h5 mb-0">Répartition par état</h2>
                        <span class="card-meta">{{ $totalRepartitionDemandes }} demande(s)</span>
                    </div>
                    <div class="card-body d-flex flex-column justify-content-center">
                        @if ($repartitionDemandesParEtat === [])
                            <p class="text-body-secondary mb-0">Aucune demande d’intervention.</p>
                        @else
                            @include('admin.partials.donut', [
                                'segments' => $repartitionDemandesParEtat,
                                'centerLabel' => 'demandes',
                                'ariaLabel' => 'Répartition des demandes d’intervention par état',
                            ])
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Ligne 4 : demandes créées par mois, pleine largeur --}}
        <div class="row g-3 mb-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-header card-section-header">
                        <h2 class="card-title h5 mb-0">Demandes d’intervention par mois</h2>
                        <span class="card-meta">{{ count($histogrammeDemandesParMois['labels']) }} derniers mois</span>
                    </div>
                    <div class="card-body">
                        @include('admin.partials.bar-chart', [
                            'labels' => $histogrammeDemandesParMois['labels'],
                            'values' => $histogrammeDemandesParMois['values'],
                            'ariaLabel' => 'Nombre de demandes d’intervention créées par mois',
                        ])
                    </div>
                </div>
            </div>
        </div>
    @endcan

    <x-app-informations-cards />

@endsection
