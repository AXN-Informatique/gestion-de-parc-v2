{{-- En-tête : le contrat lui-même (n°, intitulé), puis client, état et période. --}}
@extends('layouts.admin', [
    'title' => 'Contrat de maintenance n° '.e($contratMaintenance->numero_contrat),
    'titlePage' => 'Contrat n° '.e($contratMaintenance->numero_contrat)
        .($contratMaintenance->intitule ? ' — '.e($contratMaintenance->intitule) : ''),
    'titlePageComplement' => e($client->raison_sociale)
        .($contratMaintenance->etat ? ' · '.e($contratMaintenance->etat->libelle) : '')
        .' · '.e($contratMaintenance->date_debut?->format('d/m/Y')).' → '.e($contratMaintenance->date_fin?->format('d/m/Y')),
])

{{-- Page de modification : l'ajout d'un autre contrat reste accessible, en action secondaire. --}}
@section('context-zone-second')
    <div class="btn-group" role="group">
        <a href="{{ route('admin.clients.edit', $client) }}#support" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
        <button type="button" class="btn btn-outline-secondary"
            x-data x-on:click="$dispatch('ouvrir-ajout-contrat')">
            <i class="fa-light fa-plus"></i> Nouveau contrat
        </button>
    </div>
@endsection

@section('content')
    {{-- Modale d'ajout d'un autre contrat (bouton « Nouveau contrat »). --}}
    <livewire:ajout-contrat-maintenance-modal :client="$client" />

    <form action="{{ route('admin.clients.contrats-maintenance.update', [$client, $contratMaintenance]) }}" method="POST" accept-charset="UTF-8" novalidate>
        @csrf
        @method('PUT')
        @include('admin.clients.contrats-maintenance.partials.form')
    </form>

    {{-- Formulaire du recalcul du solde, hors du formulaire principal (pas de
         formulaires imbriqués) : son bouton, dans le panneau « Suivi du solde »,
         s'y rattache par l'attribut `form`. --}}
    <form id="recalculer-solde" method="POST" accept-charset="UTF-8"
        action="{{ route('admin.clients.contrats-maintenance.solde.recalculer', ['client' => $client, 'contrat' => $contratMaintenance]) }}">
        @csrf
    </form>
@endsection
