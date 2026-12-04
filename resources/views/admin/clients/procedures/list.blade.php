@extends('layouts.admin', [
    'title' => 'Procédures',
    'titlePage' => 'Procédures',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.procedures.list', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            title="Ajouter une procédure"
            data-bs-toggle="modal"
            data-bs-target="#procedures-modal-create" />
        <a href="{{ route('admin.clients.edit', $client) }}#parc" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    {{-- Modale de modification (titre ou bouton « Modifier » d'une ligne). Après
         une création, elle s'ouvre sur la nouvelle procédure pour y joindre des
         fichiers. --}}
    <livewire:modification-procedure-modal :client="$client" />
    @if (session('procedure-a-modifier'))
        <div x-data x-init="$nextTick(() => $dispatch('modifier-procedure', { id: {{ (int) session('procedure-a-modifier') }} }))"></div>
    @endif

    <div id="procedures-list-content-wrapper">
        <x-clients.listing-card :items="$procedures" :action="route('admin.clients.procedures.list', $client)" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.procedures.list', $client)">
                @include('admin.clients.procedures.partials.list-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #procedures-list-content-wrapper -->

    {{-- Modale de création --}}
    @include('admin.clients.procedures.partials.form-modal', [
        'client' => $client,
        'procedure' => $procedure,
        'useOld' => old('_modal') === 'create',
    ])
@endsection

@if (old('_modal') === 'create')
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modalElement = document.getElementById('procedures-modal-create');

                if (modalElement) {
                    bootstrap.Modal.getOrCreateInstance(modalElement).show();
                }
            });
        </script>
    @endpush
@endif

@include('search-helpers::init-features')
