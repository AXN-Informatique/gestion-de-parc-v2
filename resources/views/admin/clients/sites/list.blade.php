@extends('layouts.admin', [
    'title' => 'Sites',
    'titlePage' => 'Sites',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.sites.list', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            title="Ajouter un site"
            data-bs-toggle="modal"
            data-bs-target="#clients-sites-modal-create" />
        <x-btn-archives :url="route('admin.clients.sites.archives', $client)">
            <x-slot:end-content>
                <span class="badge text-bg-light">{{ $sitesArchives }}</span>
            </x-slot>
        </x-btn-archives>
        <a href="{{ route('admin.clients.edit', $client) }}#parc" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <div id="clients-sites-list-content-wrapper">
        <x-clients.listing-card :items="$sites" :action="route('admin.clients.sites.list', $client)" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.sites.list', $client)">
                @include('admin.clients.sites.partials.list-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #clients-sites-list-content-wrapper -->

    {{-- Modale de création --}}
    @include('admin.clients.sites.partials.form-modal', [
        'client' => $client,
        'site' => $site,
        'useOld' => old('_modal') === 'create',
    ])

    {{-- Une modale de modification par site affiché --}}
    @foreach ($sites as $siteLigne)
        @include('admin.clients.sites.partials.form-modal', [
            'client' => $client,
            'site' => $siteLigne,
            'useOld' => old('_modal') === 'edit-'.$siteLigne->id,
        ])
    @endforeach
@endsection

@if (old('_modal'))
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modalElement = document.getElementById('clients-sites-modal-' + @json(old('_modal')));

                if (modalElement) {
                    bootstrap.Modal.getOrCreateInstance(modalElement).show();
                }
            });
        </script>
    @endpush
@endif

@include('search-helpers::init-features')
