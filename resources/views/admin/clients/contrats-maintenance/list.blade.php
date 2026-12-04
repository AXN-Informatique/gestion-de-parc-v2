@extends('layouts.admin', [
    'title' => 'Contrats de maintenance',
    'titlePage' => 'Contrats de maintenance',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.contrats-maintenance.list', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create title="Ajouter un contrat de maintenance"
            x-data x-on:click.prevent="$dispatch('ouvrir-ajout-contrat')" />
        <a href="{{ route('admin.exports.index', ['client' => $client->id]) }}"
            class="btn btn-outline-secondary" title="Exporter les heures d’intervention du client">
            <i class="fa-light fa-file-excel"></i> Export des heures
        </a>
        <a href="{{ route('admin.clients.edit', $client) }}#support" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    {{-- Modale d'ajout d'un contrat (bouton « Ajouter un contrat de maintenance »). --}}
    <livewire:ajout-contrat-maintenance-modal :client="$client" />

    <div id="clients-contrats-maintenance-list-content-wrapper">
        <x-clients.listing-card :items="$contratsMaintenance" :action="route('admin.clients.contrats-maintenance.list', $client)" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.contrats-maintenance.list', $client)">
                @include('admin.clients.contrats-maintenance.partials.list-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #clients-contrats-maintenance-list-content-wrapper -->
@endsection

@include('search-helpers::init-features')
