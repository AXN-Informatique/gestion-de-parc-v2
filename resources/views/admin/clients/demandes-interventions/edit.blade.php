@extends('layouts.admin', [
    'title' => 'Modifier une demande d’intervention',
    'titlePage' => 'Demande d’intervention n° '.$demande->numero_ticket_client,
    'titlePageComplement' => e($client->raison_sociale).($demande->titre ? ' — '.e($demande->titre) : ''),
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create title="Ajouter une demande"
            x-data x-on:click.prevent="$dispatch('ouvrir-ajout-demande')" />
        {{-- Sorties documentaires de la fiche complète : demande et tous ses
             comptes-rendus (legacy : liens « imprimer », « PDF » et « envoyer
             par e-mail » de clt_tache.php). --}}
        <a href="{{ route('admin.clients.demandes-interventions.fiche', [$client, $demande]) }}" target="_blank"
            rel="noopener" class="btn btn-outline-secondary">
            <i class="fa-light fa-print"></i> Imprimer
        </a>
        <a href="{{ route('admin.clients.demandes-interventions.fiche.pdf', [$client, $demande]) }}" target="_blank"
            rel="noopener" class="btn btn-outline-secondary">
            <i class="fa-light fa-file-pdf"></i> PDF
        </a>
        <button type="button" class="btn btn-outline-secondary" x-data x-on:click="$dispatch('ouvrir-envoi-fiche')">
            <i class="fa-light fa-envelope"></i> Envoyer par e-mail
        </button>
        <a href="{{ route('admin.clients.demandes-interventions.list', $client) }}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour à la liste
        </a>
    </div>
@endsection

@section('content')
    {{-- Modale « Nouvelle demande d’intervention ». --}}
    <livewire:ajout-demande-intervention-modal :client="$client" />

    {{-- Modale d'envoi de la fiche par e-mail (bouton « Envoyer par e-mail »). --}}
    <livewire:envoi-fiche-intervention-modal :client="$client" :demande="$demande" :intervention="null" />

    {{-- Faits clés de la demande : valeurs réelles uniquement --}}
    <div class="card mb-3">
        <div class="card-facts">
            <div>
                <div class="card-facts__label">Client</div>
                <div class="card-facts__value">
                    <a href="{{ route('admin.clients.edit', $client) }}" class="text-decoration-none">{{ $client->raison_sociale }}</a>
                </div>
            </div>
            <div>
                <div class="card-facts__label">État</div>
                <div class="card-facts__value">
                    @if ($demande->etat)
                        <span class="status-dot">{{ $demande->etat->libelle }}</span>
                    @else
                        <span class="status-dot">Sans état</span>
                    @endif
                </div>
            </div>
            <div>
                <div class="card-facts__label">Validation client</div>
                <div class="card-facts__value">
                    @if ($demande->validee_par_administrateur === true)
                        <span class="status-dot status-dot--success">Validée</span>
                    @elseif ($demande->validee_par_administrateur === false)
                        <span class="status-dot status-dot--danger">Refusée</span>
                    @else
                        <span class="status-dot">Non lue</span>
                    @endif
                </div>
            </div>
            <div>
                <div class="card-facts__label">Temps total</div>
                <div class="card-facts__value">{{ duree_heures_minutes($demande->duree_totale_minutes) }}</div>
            </div>
        </div>
    </div>

    <form action="{{ route('admin.clients.demandes-interventions.update', [$client, $demande]) }}" method="POST"
        accept-charset="UTF-8" novalidate>
        @csrf
        @method('PUT')
        @include('admin.clients.demandes-interventions.partials.form')
    </form>

    {{-- Comptes-rendus et fichiers joints : carte « Suivi » et espace de travail. --}}
    @include('admin.clients.demandes-interventions.partials.suivi')
    <livewire:suivi-demande-modal :client="$client" :demande="$demande" />
@endsection
