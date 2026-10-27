@extends('layouts.admin', [
    'title' => 'Suivi du solde',
    'titlePage' => 'Suivi du solde',
    'titlePageComplement' => e($client->raison_sociale).' — '.e($contratMaintenance->numero_contrat),
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <form action="{{ route('admin.clients.contrats-maintenance.synthese.recalculer', ['client' => $client, 'contrat' => $contratMaintenance]) }}"
            method="POST" accept-charset="UTF-8" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-primary">
                <i class="fa-light fa-arrows-rotate"></i> Recalculer le solde
            </button>
        </form>
        <a href="{!! route('admin.clients.contrats-maintenance.edit', [$client, $contratMaintenance]) !!}"
            class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au contrat
        </a>
    </div>
@endsection

@section('content')
    <div class="alert alert-info">
        Historique tel qu’il a été enregistré : consulter ce suivi ne recalcule rien, seul le bouton
        « Recalculer le solde » déclenche le moteur de calcul (à la différence du legacy, qui
        réécrivait tout l’historique à chaque consultation d’un PDF de suivi).
    </div>

    @php
        // $historiquesSolde est trié du mois le plus récent au plus ancien
        // (ContratMaintenanceSyntheseController::show()) : le premier élément
        // porte donc le solde actuel du contrat.
        $dernierMois = $historiquesSolde->first();
        $soldeDebutDernierMois = $dernierMois?->solde_debut_minutes;
        $soldeRestant = $dernierMois?->a_reporter_minutes;
        $enDepassement = $soldeRestant !== null && $soldeRestant < 0;
        $pourcentageConsomme = ($dernierMois && $soldeDebutDernierMois > 0)
            ? (int) min(100, max(0, round(($soldeDebutDernierMois - $soldeRestant) / $soldeDebutDernierMois * 100)))
            : 0;
    @endphp

    <div class="card card-outline card-primary mb-3">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h2 class="card-title h5 mb-0">{{ $contratMaintenance->intitule ?: 'Contrat '.$contratMaintenance->numero_contrat }}</h2>
            <div class="d-flex gap-2 flex-wrap">
                <span class="badge text-bg-light text-body-secondary">{{ $contratMaintenance->type?->libelle ?: 'Type non renseigné' }}</span>
                <span class="badge text-bg-light text-body-secondary">{{ $contratMaintenance->periodicite?->libelle ?: 'Périodicité non renseignée' }}</span>
                <span class="badge text-bg-light text-body-secondary">{{ $contratMaintenance->etat?->libelle ?: 'État non renseigné' }}</span>
            </div>
        </div>
        <div class="card-body">
            @if ($dernierMois)
                <div class="d-flex align-items-baseline gap-2 flex-wrap mb-2">
                    <span @class(['fs-2 fw-semibold font-monospace', 'text-danger' => $enDepassement])>
                        {{ duree_heures_minutes($soldeRestant) }}
                    </span>
                    <span class="text-body-secondary">
                        {{ $enDepassement ? 'de dépassement' : 'restant' }}
                        sur {{ duree_heures_minutes($soldeDebutDernierMois) }} disponibles en {{ $dernierMois->mois->translatedFormat('F Y') }}
                    </span>
                </div>
                <div class="progress" style="height: .75rem;" role="progressbar"
                    aria-label="Solde consommé" aria-valuenow="{{ $pourcentageConsomme }}" aria-valuemin="0" aria-valuemax="100">
                    <div @class([
                        'progress-bar',
                        'bg-danger' => $enDepassement,
                        'bg-warning' => ! $enDepassement && $pourcentageConsomme >= 90,
                        'bg-primary' => ! $enDepassement && $pourcentageConsomme < 90,
                    ]) style="width: {{ $pourcentageConsomme }}%"></div>
                </div>
                <div class="small text-body-secondary mt-1">
                    {{ $pourcentageConsomme }} % consommé
                    @if ($enDepassement)
                        <span class="text-danger">— dépassement de {{ duree_heures_minutes(abs($soldeRestant)) }}</span>
                    @endif
                </div>
            @else
                <p class="text-body-secondary mb-0">
                    Aucun mois calculé pour l’instant — utilisez « Recalculer le solde » pour générer le suivi.
                </p>
            @endif
        </div><!-- .card-body -->
        <ul class="list-group list-group-flush">
            <li class="list-group-item row g-0">
                <span class="col-sm-3 text-body-secondary">Période</span>
                <span class="col-sm-9">
                    du {{ $contratMaintenance->date_debut?->format('d/m/Y') }}
                    au {{ $contratMaintenance->date_fin?->format('d/m/Y') }}
                    ({{ $contratMaintenance->duree_mois }} mois)
                </span>
            </li>
            <li class="list-group-item row g-0">
                <span class="col-sm-3 text-body-secondary">Forfait mensuel</span>
                <span class="col-sm-9">{{ duree_heures_minutes($contratMaintenance->duree_forfait_minutes) }}</span>
            </li>
            <li class="list-group-item row g-0">
                <span class="col-sm-3 text-body-secondary">Solde initial</span>
                <span class="col-sm-9">{{ duree_heures_minutes($contratMaintenance->solde_initial_minutes) }}</span>
            </li>
            <li class="list-group-item row g-0">
                <span class="col-sm-3 text-body-secondary">Dépassement autorisé</span>
                <span class="col-sm-9">
                    {{ duree_heures_minutes($contratMaintenance->depassement_autorise_minutes) }}
                    @if (! $contratMaintenance->depassement_facturable)
                        <span class="badge text-bg-secondary">non facturable</span>
                    @endif
                </span>
            </li>
            <li class="list-group-item row g-0">
                <span class="col-sm-3 text-body-secondary">Plafond de report</span>
                <span class="col-sm-9">
                    @if ($contratMaintenance->est_plafonne)
                        {{ duree_heures_minutes($contratMaintenance->plafond_minutes) }}
                    @else
                        <span class="text-body-secondary">contrat non plafonné</span>
                    @endif
                </span>
            </li>
        </ul>
    </div><!-- .card -->

    @include('admin.clients.contrats-maintenance.partials.historique-solde')
@endsection
