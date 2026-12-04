@extends('layouts.admin', [
    'title' => 'Imprimantes',
    'titlePage' => 'Imprimantes',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.imprimantes.list', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            title="Ajouter une imprimante"
            data-bs-toggle="modal"
            data-bs-target="#clients-imprimantes-modal-create" />
        <x-btn-archives :url="route('admin.clients.imprimantes.archives', $client)">
            <x-slot:end-content>
                <span class="badge text-bg-light">{{ $imprimantesArchivees }}</span>
            </x-slot>
        </x-btn-archives>
        <a href="{{ route('admin.clients.edit', $client) }}#parc" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <div id="clients-imprimantes-list-content-wrapper">
        <x-clients.listing-card :items="$imprimantes" :action="route('admin.clients.imprimantes.list', $client)" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.imprimantes.list', $client)">
                @include('admin.clients.imprimantes.partials.list-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #clients-imprimantes-list-content-wrapper -->

    {{-- Modale de création --}}
    @include('admin.clients.imprimantes.partials.form-modal', [
        'client' => $client,
        'imprimante' => $imprimante,
        'sites' => $sites,
        'modelesImprimantes' => $modelesImprimantes,
        'useOld' => old('_modal') === 'create',
    ])

    {{-- Une modale de modification par imprimante affichée --}}
    @foreach ($imprimantes as $imprimanteLigne)
        @include('admin.clients.imprimantes.partials.form-modal', [
            'client' => $client,
            'imprimante' => $imprimanteLigne,
            'sites' => $sites,
            'modelesImprimantes' => $modelesImprimantes,
            'useOld' => old('_modal') === 'edit-'.$imprimanteLigne->id,
        ])
    @endforeach
@endsection

@if (old('_modal'))
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modalElement = document.getElementById('clients-imprimantes-modal-' + @json(old('_modal')));

                if (modalElement) {
                    bootstrap.Modal.getOrCreateInstance(modalElement).show();
                }
            });
        </script>
    @endpush
@endif

@include('search-helpers::init-features')
