{{--
    Suivi d'un contrat de maintenance du client connecté (legacy `tache_lst.php`
    vu depuis un compte client), **en lecture seule intégrale** — administrateur
    client compris.

    Le legacy verrouille (`disabled`) les trois seuls champs saisissables de cet
    écran — excédent facturé, case « excédent validé », commentaire d'excédent —
    dès que le compte connecté est un compte client hors profil AXN, sans
    exception ; il masque même leurs `<input>` derrière un `display:none` et ne
    rend le bouton d'enregistrement que pour un profil AXN. Aucun formulaire ici,
    donc, et aucun bouton « Recalculer » (geste AXN).

    **Champs réservés à AXN, absents de cette vue** (blocs `if ($LogProfil ==
    "ADM")` du legacy) : « Plafonné à » dans le résumé, « Solde Actuel » et
    « Plaf. » dans la synthèse mensuelle.

    Variables attendues : `$client`, `$contratMaintenance`, `$historiquesSolde`,
    `$consommations`, `$moisSelectionne`, `$interventionsDuMois`.
--}}
@extends('layouts.espace-client', [
    'title' => 'Contrat '.e($contratMaintenance->numero_contrat),
    'titlePage' => 'Contrat '.$contratMaintenance->numero_contrat,
    'titlePageComplement' => $contratMaintenance->intitule ? e($contratMaintenance->intitule) : null,
])

@section('context-zone')
    <x-btn-back-list :url="route('espace-client.contrats-maintenance.list', session('espace-client-contrats-maintenance-qs', []))" />
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h2 class="card-title h5 mb-0"><i class="fa-light fa-file-contract"></i> Résumé</h2>
        </div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">N° de contrat</dt>
                <dd class="col-sm-3">{{ $contratMaintenance->numero_contrat }}</dd>

                <dt class="col-sm-3">Période</dt>
                <dd class="col-sm-3">
                    du {{ $contratMaintenance->date_debut?->format('d/m/Y') ?: '—' }}
                    au {{ $contratMaintenance->date_fin?->format('d/m/Y') ?: '—' }}
                </dd>

                <dt class="col-sm-3">Quota mensuel</dt>
                <dd class="col-sm-3">{{ duree_heures_minutes($contratMaintenance->duree_forfait_minutes) }}</dd>

                <dt class="col-sm-3">Excédent autorisé</dt>
                <dd class="col-sm-3">{{ duree_heures_minutes($contratMaintenance->depassement_autorise_minutes) }}</dd>

                <dt class="col-sm-3">Mode de facturation</dt>
                <dd class="col-sm-3">{{ $contratMaintenance->paiement?->libelle ?: '—' }}</dd>

                <dt class="col-sm-3">Périodicité</dt>
                <dd class="col-sm-3">{{ $contratMaintenance->periodicite?->libelle ?: '—' }}</dd>

                <dt class="col-sm-3">Télémaintenance</dt>
                <dd class="col-sm-3">
                    @if ($contratMaintenance->acces_telemaintenance)
                        <span class="badge text-bg-success">Incluse</span>
                    @else
                        <span class="badge text-bg-light text-body-secondary">Non incluse</span>
                    @endif
                </dd>
            </dl>
        </div><!-- .card-body -->
    </div><!-- .card -->

    @includeWhen($moisSelectionne !== null, 'espace-client.contrats-maintenance.partials.detail-mois')

    @include('espace-client.contrats-maintenance.partials.synthese-mensuelle')
@endsection
