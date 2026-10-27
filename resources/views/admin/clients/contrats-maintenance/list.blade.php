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
        <x-btn-create
            :url="route('admin.clients.contrats-maintenance.create', $client)"
            title="Ajouter un contrat de maintenance" />
        <a href="{!! route('admin.clients.contrats-maintenance.export-heures', $client) !!}"
            class="btn btn-outline-secondary" title="Exporter les heures d’intervention du client">
            <i class="fa-light fa-file-excel"></i> Export des heures
        </a>
        <a href="{!! route('admin.clients.edit', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <div id="clients-contrats-maintenance-list-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.clients.contrats-maintenance.list', $client)">
            @include('admin.clients.contrats-maintenance.partials.list-table')
        </x-search-helpers::advanced-search>

        @if ($contratsMaintenance instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $contratsMaintenance->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.clients.contrats-maintenance.list', $client)"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $contratsMaintenance->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #clients-contrats-maintenance-list-content-wrapper -->
@endsection

@include('search-helpers::init-features')
