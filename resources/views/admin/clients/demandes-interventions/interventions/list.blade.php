@extends('layouts.admin', [
    'title' => 'Comptes-rendus d’intervention',
    'titlePage' => 'Comptes-rendus d’intervention',
    'titlePageComplement' => e($client->raison_sociale).' — demande n° '.$demande->numero_ticket_client,
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.demandes-interventions.interventions.list', [$client, $demande])" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create title="Ajouter un compte-rendu"
            x-data x-on:click.prevent="$dispatch('ouvrir-ajout-compte-rendu')" />
        <a href="{!! route('admin.clients.demandes-interventions.edit', [$client, $demande]) !!}"
            class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour à la demande
        </a>
    </div>
@endsection

@section('content')
    {{-- Modale d'ajout d'un compte-rendu (bouton « Ajouter un compte-rendu »). --}}
    <livewire:ajout-compte-rendu-modal :client="$client" :demande="$demande" />

    <div id="interventions-list-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.clients.demandes-interventions.interventions.list', [$client, $demande])">
            @include('admin.clients.demandes-interventions.interventions.partials.list-table')
        </x-search-helpers::advanced-search>

        @if ($interventions instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $interventions->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.clients.demandes-interventions.interventions.list', [$client, $demande])"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $interventions->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #interventions-list-content-wrapper -->
@endsection

@include('search-helpers::init-features')
