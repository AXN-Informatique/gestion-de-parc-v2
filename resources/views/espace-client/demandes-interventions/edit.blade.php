@extends('layouts.espace-client', [
    'title' => 'Demande d’intervention n° '.$demande->numero_ticket_client,
    'titlePage' => 'Demande d’intervention n° '.$demande->numero_ticket_client,
    'titlePageComplement' => $demande->titre ? e($demande->titre) : '<em>Sans titre</em>',
])

@section('context-zone')
    <div class="btn-group" role="group">
        {{-- Sorties documentaires de la fiche complète : demande et tous ses
             comptes-rendus (legacy : liens « imprimer » et « PDF » de
             clt_tache.php). Pas d'envoi par e-mail : c'est un écran AXN. --}}
        <a href="{!! route('espace-client.demandes-interventions.fiche', $demande) !!}" target="_blank"
            rel="noopener" class="btn btn-outline-secondary">
            <i class="fa-light fa-print"></i> Imprimer
        </a>
        <a href="{!! route('espace-client.demandes-interventions.fiche.pdf', $demande) !!}" target="_blank"
            rel="noopener" class="btn btn-outline-secondary">
            <i class="fa-light fa-file-pdf"></i> PDF
        </a>
        <x-btn-back-list :url="route('espace-client.demandes-interventions.list', session('espace-client-demandes-interventions-qs', []))" />
    </div>
@endsection

@section('content')
    {{-- Validation par l'administrateur client (legacy `validation_adm_client`).
         Le bloc n'apparaît que si le compte connecté peut agir : administrateur
         d'un client « complexe ». `$peutValider` est calculé par le contrôleur,
         qui le revérifie à l'exécution des deux actions. --}}
    @if ($peutValider)
        <div class="card mb-3">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <strong>Validation de la demande :</strong>
                    @if ($demande->validee_par_administrateur === true)
                        <span class="badge text-bg-success">Validée</span>
                    @elseif ($demande->validee_par_administrateur === false)
                        <span class="badge text-bg-danger">Refusée</span>
                    @else
                        <span class="badge text-bg-warning">Non lue</span>
                    @endif
                </div>
                <div class="d-flex gap-2">
                    <form action="{{ route('espace-client.demandes-interventions.valider', $demande) }}" method="POST"
                        class="mb-0">
                        @csrf
                        <button type="submit" class="btn btn-success">
                            <i class="fa-light fa-check"></i> Valider
                        </button>
                    </form>
                    <form action="{{ route('espace-client.demandes-interventions.refuser', $demande) }}" method="POST"
                        class="mb-0"
                        onsubmit="return confirm('Refuser cette demande d’intervention ?');">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger">
                            <i class="fa-light fa-xmark"></i> Refuser
                        </button>
                    </form>
                </div>
            </div><!-- .card-body -->
        </div><!-- .card -->
    @elseif ($client->est_complexe)
        <div class="alert alert-secondary">
            @if ($demande->validee_par_administrateur === true)
                Cette demande a été validée par l’administrateur client.
            @elseif ($demande->validee_par_administrateur === false)
                Cette demande a été refusée par l’administrateur client.
            @else
                Cette demande est en attente de validation par l’administrateur client.
            @endif
        </div>
    @endif

    <form action="{{ route('espace-client.demandes-interventions.update', $demande) }}" method="POST"
        accept-charset="UTF-8" novalidate>
        @csrf
        @method('PUT')
        @include('espace-client.demandes-interventions.partials.form')
    </form>

    @include('espace-client.demandes-interventions.partials.interventions')

    @include('espace-client.demandes-interventions.partials.fichiers')
@endsection
