@extends('layouts.admin-maquette', [
    'title' => 'Clients',
    'titlePage' => 'Clients',
    'titlePageComplement' => 'Entreprises clientes et leur annuaire',
    'breadcrumbs' => false,
])

@php
    // Statut contrat : absent de la requête du contrôleur, dérivé ici de l'identifiant
    // (démonstration). Renvoie [libellé, tonalité de statut].
    $statutContratDemo = function ($client): array {
        return match ($client->id % 3) {
            0 => ['Échéance proche', 'warning'],
            1 => [($client->id % 4 + 1).' contrat(s) actif(s)', 'success'],
            default => ['Aucun contrat', 'secondary'],
        };
    };
@endphp

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.list')" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.create')"
            title="Ajouter un client" />
        <a href="{!! route('admin.clients.journal-connexions.list') !!}" class="btn btn-outline-secondary"
            title="Journal des connexions à l’extranet client">
            <i class="fa-light fa-right-to-bracket"></i> Connexions
        </a>
        <a href="{!! route('admin.clients.recherche-postes') !!}" class="btn btn-outline-secondary"
            title="Rechercher un poste dans le parc de tous les clients">
            <i class="fa-light fa-magnifying-glass"></i> Recherche postes
        </a>
        <div class="btn-group" role="group">
            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fa-light fa-file-excel"></i> Exports
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <a class="dropdown-item" href="{!! route('admin.clients.export-temps-interventions') !!}">
                        Temps d’intervention (tous clients)
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="{!! route('admin.clients.export-situation-contrats-maintenance') !!}">
                        Situation des contrats de maintenance
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="{!! route('admin.clients.export-mensuel-contrats-maintenance') !!}">
                        Détail mensuel des contrats de maintenance
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="{!! route('admin.clients.export-postes-transversal') !!}">
                        Parc de postes (tous clients)
                    </a>
                </li>
            </ul>
        </div>
        <x-btn-archives :url="route('admin.clients.archives')" />
    </div>
@endsection

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        {{-- Filtres rapides : les mêmes paramètres que la liste réelle --}}
        <div class="btn-group" role="group" aria-label="Filtres rapides">
            <a href="{{ route('admin.clients.list') }}" class="btn btn-sm btn-primary">Tous</a>
            <a href="{{ route('admin.clients.list', ['s' => ['a_renouveler' => 1]]) }}" class="btn btn-sm btn-outline-secondary">
                Contrat à renouveler
            </a>
            <a href="{{ route('admin.clients.list', ['s' => ['sans_contrat' => 1]]) }}" class="btn btn-sm btn-outline-secondary">
                Sans contrat
            </a>
        </div>
        <span class="small text-body-secondary">{{ $clients->count() }} client(s) affiché(s)</span>
    </div>

    <div class="card">
        <div class="card-header card-section-header">
            <h2 class="card-title h5 mb-0">Annuaire des clients</h2>
            <span class="card-meta">Tri par raison sociale</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th scope="col">Client</th>
                        <th scope="col">Téléphone</th>
                        <th scope="col">Identifiant</th>
                        <th scope="col">
                            Statut contrat <span class="badge-demo ms-1">Démo</span>
                        </th>
                        <th scope="col">Créé le</th>
                        <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="align-middle">
                    @forelse ($clients as $client)
                        @php
                            [$libelleContrat, $toneContrat] = $statutContratDemo($client);
                        @endphp
                        <tr>
                            <td class="text-nowrap">
                                <a href="{{ route('admin.clients.edit', $client) }}" class="table-title">
                                    {{ $client->raison_sociale }}
                                </a>
                                @if ($client->ville)
                                    <div class="small text-body-secondary">{{ $client->code_postal }} {{ $client->ville }}</div>
                                @endif
                            </td>
                            <td class="text-nowrap">{{ $client->telephone }}</td>
                            <td class="font-monospace">{{ $client->identifiant_connexion }}</td>
                            <td class="text-nowrap">
                                <span class="status-dot status-dot--{{ $toneContrat }}">{{ $libelleContrat }}</span>
                            </td>
                            <td class="text-nowrap font-monospace">{{ $client->date_creation?->format('d/m/Y') }}</td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <x-btn-edit
                                        :url="route('admin.clients.edit', $client)"
                                        :title="'Modifier '.e($client->raison_sociale)" />
                                    <x-btn-archive
                                        :url="route('admin.clients.archive', $client)"
                                        :form-id="'client-'.$client->id"
                                        :title="'Archiver '.e($client->raison_sociale)"
                                        :confirm="'Archiver le client « '.e($client->raison_sociale).' » ? Il ne sera plus proposé à la saisie et perdra l’accès à l’extranet.'" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-body-secondary py-4">Aucun client.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-footer">
            <span>Affichage de 1 à {{ $clients->count() }} sur {{ $clients->count() }}</span>
        </div>
    </div><!-- .card -->
@endsection
