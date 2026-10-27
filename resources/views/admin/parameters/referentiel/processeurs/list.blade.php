@extends('layouts.admin', [
    'title' => 'Processeurs',
    'titlePage' => 'Processeurs',
    'titlePageComplement' => 'Référentiel des processeurs utilisés par les postes',
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.parameters.referentiel.processeurs.list')" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            title="Ajouter un processeur"
            data-bs-toggle="modal"
            data-bs-target="#referentiel-processeurs-modal-create" />
        <x-btn-archives :url="route('admin.parameters.referentiel.processeurs.archives')">
            <x-slot:end-content>
                <span class="badge text-bg-light">{{ $processeursArchives }}</span>
            </x-slot>
        </x-btn-archives>
    </div>
@endsection

@section('content')
    <div id="referentiel-processeurs-list-content-wrapper">
        <x-clients.listing-card :items="$processeurs" :action="route('admin.parameters.referentiel.processeurs.list')" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.parameters.referentiel.processeurs.list')">
                @include('admin.parameters.referentiel.processeurs.partials.list-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #referentiel-processeurs-list-content-wrapper -->

    {{-- Modale de création --}}
    @include('admin.parameters.referentiel.processeurs.partials.form-modal', [
        'processeur' => $processeur,
        'useOld' => old('_modal') === 'create',
    ])

    {{-- Une modale de modification par processeur affiché --}}
    @foreach ($processeurs as $processeur)
        @include('admin.parameters.referentiel.processeurs.partials.form-modal', [
            'processeur' => $processeur,
            'useOld' => old('_modal') === 'edit-'.$processeur->id,
        ])
    @endforeach
@endsection

@if (old('_modal'))
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modalElement = document.getElementById('referentiel-processeurs-modal-' + @json(old('_modal')));

                if (modalElement) {
                    bootstrap.Modal.getOrCreateInstance(modalElement).show();
                }
            });
        </script>
    @endpush
@endif

@include('search-helpers::init-features')
