@extends('layouts.admin-maquette', [
    'title' => 'Tableau de bord',
    'titlePage' => 'Tableau de bord',
    'titlePageComplement' => 'Bienvenue sur l’interface de gestion du site Web',
    'breadcrumbs' => false,
])

@php
    // Données de démonstration : absentes du DashboardController. Chaque widget
    // qui les utilise porte un badge « Démo ».
    $demoMois = ['Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.'];
    $demoDemandesParMois = [14, 18, 9, 11, 21, 17];
    $demoRepartitionEtats = [
        ['label' => 'Nouvelle', 'value' => 9],
        ['label' => 'En cours', 'value' => 14],
        ['label' => 'Résolue', 'value' => 27],
        ['label' => 'Sans état', 'value' => 4],
    ];
@endphp

@section('content')

    <a id="notifications" class="anchor"></a>
    <x-axn-announcements-alerts />

    @can('manage clients')
        {{-- Bandeau d'indicateurs : valeurs réelles, tendances de démonstration --}}
        <div class="card kpi-strip mb-3">
            @include('admin.maquettes.horizon.partials.kpi-strip-item', [
                'label' => 'Demandes sans état',
                'value' => $nombreDemandesSansEtat,
                'icon' => 'clipboard-list-check',
                'description' => 'Tous clients confondus',
                'tone' => $nombreDemandesSansEtat > 0 ? 'warning' : null,
                'status' => $nombreDemandesSansEtat > 0
                    ? ['label' => 'À traiter', 'tone' => 'warning']
                    : ['label' => 'À jour', 'tone' => 'success'],
                'trend' => ['value' => '+3', 'direction' => 'up', 'period' => 'sur 7 j.'],
                'demo' => true,
                'href' => '#attention',
                'hrefLabel' => 'Voir les demandes sans état',
            ])
            @include('admin.maquettes.horizon.partials.kpi-strip-item', [
                'label' => 'Contrats à renouveler',
                'value' => $nombreContratsARenouveler,
                'icon' => 'file-contract',
                'description' => 'Maintenance, échéance sous 30 jours',
                'tone' => $nombreContratsARenouveler > 0 ? 'warning' : null,
                'status' => $nombreContratsARenouveler > 0
                    ? ['label' => 'Échéance proche', 'tone' => 'warning']
                    : ['label' => 'Aucune échéance', 'tone' => 'success'],
                'trend' => ['value' => '-1', 'direction' => 'down', 'period' => 'sur 30 j.'],
                'demo' => true,
                'href' => '#echeances',
                'hrefLabel' => 'Voir les contrats à renouveler',
            ])
            @include('admin.maquettes.horizon.partials.kpi-strip-item', [
                'label' => 'Licences en dépassement',
                'value' => $nombreLicencesEnDepassement,
                'icon' => 'compact-disc',
                'description' => 'Logiciels, tous clients confondus',
                'tone' => $nombreLicencesEnDepassement > 0 ? 'danger' : null,
                'status' => $nombreLicencesEnDepassement > 0
                    ? ['label' => 'Dépassement', 'tone' => 'danger']
                    : ['label' => 'Conforme', 'tone' => 'success'],
                'trend' => ['value' => '0', 'direction' => 'up', 'period' => 'sur 7 j.'],
                'demo' => true,
            ])
            @include('admin.maquettes.horizon.partials.kpi-strip-item', [
                'label' => 'Postes en fin de garantie',
                'value' => $nombrePostesGarantieBientotExpiree,
                'icon' => 'desktop',
                'description' => 'Postes actifs, échéance sous 30 jours',
                'tone' => $nombrePostesGarantieBientotExpiree > 0 ? 'warning' : null,
                'status' => $nombrePostesGarantieBientotExpiree > 0
                    ? ['label' => 'À anticiper', 'tone' => 'warning']
                    : ['label' => 'Aucun', 'tone' => 'success'],
                'trend' => ['value' => '+5', 'direction' => 'up', 'period' => 'sur 30 j.'],
                'demo' => true,
                'href' => route('admin.clients.recherche-postes'),
                'hrefLabel' => 'Rechercher les postes en fin de garantie',
            ])
        </div>

        {{-- Ligne 2 : ce qui demande une action (large), et les échéances --}}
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
                                            {{ $contrat->client?->raison_sociale }} — expire le {{ $contrat->date_fin->format('d/m/Y') }}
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
                <a id="echeances" class="anchor"></a>
                <div class="card h-100">
                    <div class="card-header card-section-header">
                        <h2 class="card-title h5 mb-0">Échéances contrats</h2>
                        <span class="card-meta">Sous 30 jours</span>
                    </div>
                    <ul class="list-group list-group-flush">
                        @forelse ($contratsAEcheance as $contrat)
                            <li class="list-group-item d-flex align-items-center justify-content-between gap-2">
                                <span class="fw-semibold text-truncate">{{ $contrat->client?->raison_sociale }}</span>
                                <span class="status-dot status-dot--warning text-nowrap font-monospace">
                                    {{ $contrat->date_fin->format('d/m/Y') }}
                                </span>
                            </li>
                        @empty
                            <li class="list-group-item text-body-secondary">Aucune échéance sous 30 jours.</li>
                        @endforelse
                    </ul>
                    <div class="card-footer bg-transparent border-0 pt-0">
                        <a href="{{ route('admin.clients.list', ['s' => ['a_renouveler' => 1]]) }}" class="small">
                            Voir les clients à renouveler
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Ligne 3 : activité réelle (large), répartition de démonstration --}}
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
                                        <td class="text-end text-nowrap font-monospace">{{ $demande->created_at?->format('d/m/Y') }}</td>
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
                        <span class="badge-demo">Démo</span>
                    </div>
                    <div class="card-body d-flex flex-column justify-content-center">
                        @include('admin.maquettes.horizon.partials.donut', [
                            'segments' => $demoRepartitionEtats,
                            'centerLabel' => 'demandes',
                            'ariaLabel' => 'Répartition des demandes par état (données de démonstration)',
                        ])
                    </div>
                </div>
            </div>
        </div>

        {{-- Ligne 4 : tendance de démonstration, pleine largeur --}}
        <div class="row g-3 mb-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-header card-section-header">
                        <h2 class="card-title h5 mb-0">Demandes ouvertes par mois</h2>
                        <span class="badge-demo">Démo</span>
                    </div>
                    <div class="card-body">
                        @include('admin.maquettes.horizon.partials.bar-chart', [
                            'labels' => $demoMois,
                            'values' => $demoDemandesParMois,
                            'ariaLabel' => 'Demandes ouvertes par mois (données de démonstration)',
                        ])
                    </div>
                </div>
            </div>
        </div>
    @endcan

    <x-app-informations-cards />

@endsection
