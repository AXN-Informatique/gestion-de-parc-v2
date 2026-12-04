@extends('layouts.admin', [
    'title' => 'Éléments réseau',
    'titlePage' => 'Éléments réseau',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.elements-reseau.list', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            title="Ajouter un élément réseau"
            data-bs-toggle="modal"
            data-bs-target="#clients-elements-reseau-modal-create" />
        <x-btn-archives :url="route('admin.clients.elements-reseau.archives', $client)">
            <x-slot:end-content>
                <span class="badge text-bg-light">{{ $elementsReseauArchives }}</span>
            </x-slot>
        </x-btn-archives>
        <a href="{{ route('admin.clients.edit', $client) }}#parc" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <div id="clients-elements-reseau-list-content-wrapper">
        <x-clients.listing-card :items="$elementsReseau" :action="route('admin.clients.elements-reseau.list', $client)" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.elements-reseau.list', $client)">
                @include('admin.clients.elements-reseau.partials.list-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #clients-elements-reseau-list-content-wrapper -->

    {{-- Modale de création --}}
    @include('admin.clients.elements-reseau.partials.form-modal', [
        'client' => $client,
        'elementReseau' => $elementReseau,
        'useOld' => old('_modal') === 'create',
    ])

    {{-- Une modale de modification par élément affiché --}}
    @foreach ($elementsReseau as $elementReseauLigne)
        @include('admin.clients.elements-reseau.partials.form-modal', [
            'client' => $client,
            'elementReseau' => $elementReseauLigne,
            'useOld' => old('_modal') === 'edit-'.$elementReseauLigne->id,
        ])
    @endforeach
@endsection

@if (old('_modal'))
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modalElement = document.getElementById('clients-elements-reseau-modal-' + @json(old('_modal')));

                if (modalElement) {
                    bootstrap.Modal.getOrCreateInstance(modalElement).show();
                }
            });
        </script>
    @endpush
@endif

@include('search-helpers::init-features')
