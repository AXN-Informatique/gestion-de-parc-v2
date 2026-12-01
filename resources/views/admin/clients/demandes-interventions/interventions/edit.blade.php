@extends('layouts.admin', [
    'title' => 'Modifier un compte-rendu d’intervention',
    'titlePage' => 'Compte-rendu n° '.$intervention->numero_sequence,
    'titlePageComplement' => e($client->raison_sociale).' — demande n° '.$demande->numero_ticket_client,
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create title="Ajouter un compte-rendu"
            x-data x-on:click.prevent="$dispatch('ouvrir-ajout-compte-rendu')" />
        {{-- Mêmes sorties documentaires que sur la demande, limitées à ce seul
             compte-rendu (legacy : `id_intervention` transmis à
             clt_tache_pdf.php / clt_tache_mail.php). --}}
        <a href="{!! route('admin.clients.demandes-interventions.interventions.fiche', [$client, $demande, $intervention]) !!}"
            target="_blank" rel="noopener" class="btn btn-outline-secondary">
            <i class="fa-light fa-print"></i> Imprimer
        </a>
        <a href="{!! route('admin.clients.demandes-interventions.interventions.fiche.pdf', [$client, $demande, $intervention]) !!}"
            target="_blank" rel="noopener" class="btn btn-outline-secondary">
            <i class="fa-light fa-file-pdf"></i> PDF
        </a>
        <button type="button" class="btn btn-outline-secondary" x-data x-on:click="$dispatch('ouvrir-envoi-fiche')">
            <i class="fa-light fa-envelope"></i> Envoyer par e-mail
        </button>
        <a href="{!! route('admin.clients.demandes-interventions.edit', [$client, $demande]) !!}"
            class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour à la demande
        </a>
    </div>
@endsection

@section('content')
    {{-- Modale d'ajout d'un compte-rendu (bouton « Ajouter un compte-rendu »). --}}
    <livewire:ajout-compte-rendu-modal :client="$client" :demande="$demande" />

    {{-- Modale d'envoi de la fiche par e-mail (bouton « Envoyer par e-mail »). --}}
    <livewire:envoi-fiche-intervention-modal :client="$client" :demande="$demande" :intervention="$intervention" />

    <form action="{{ route('admin.clients.demandes-interventions.interventions.update', [$client, $demande, $intervention]) }}"
        method="POST" accept-charset="UTF-8" novalidate>
        @csrf
        @method('PUT')
        @include('admin.clients.demandes-interventions.interventions.partials.form')
    </form>

    @include('admin.clients.demandes-interventions.interventions.partials.intervenants')

    @include('admin.clients.demandes-interventions.interventions.partials.fichiers')
@endsection
