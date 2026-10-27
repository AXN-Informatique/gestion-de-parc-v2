@extends('layouts.admin', [
    'title' => 'Annuaire des utilisateurs',
    'titlePage' => 'Annuaire des utilisateurs',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.utilisateurs.list', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.utilisateurs.create', $client)"
            title="Ajouter un utilisateur" />
        <x-btn-archives :url="route('admin.clients.utilisateurs.archives', $client)">
            <x-slot:end-content>
                <span class="badge text-bg-light">{{ $utilisateursArchives }}</span>
            </x-slot>
        </x-btn-archives>
        <a href="{!! route('admin.clients.edit', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <div id="clients-utilisateurs-list-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.clients.utilisateurs.list', $client)">
            @include('admin.clients.utilisateurs.partials.list-table')
        </x-search-helpers::advanced-search>

        @if ($utilisateurs instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $utilisateurs->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.clients.utilisateurs.list', $client)"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $utilisateurs->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #clients-utilisateurs-list-content-wrapper -->
@endsection

@include('search-helpers::init-features')
