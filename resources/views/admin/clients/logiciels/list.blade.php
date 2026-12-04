@extends('layouts.admin', [
    'title' => 'Logiciels',
    'titlePage' => 'Logiciels',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.logiciels.list', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            title="Ajouter une licence"
            data-bs-toggle="modal"
            data-bs-target="#clients-logiciels-modal-create" />
        <x-btn-archives :url="route('admin.clients.logiciels.archives', $client)">
            <x-slot:end-content>
                <span class="badge text-bg-light">{{ $licencesArchivees }}</span>
            </x-slot>
        </x-btn-archives>
        <a href="{{ route('admin.clients.edit', $client) }}#parc" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <div id="clients-logiciels-list-content-wrapper">
        <div class="card mb-3">
            <div class="card-body d-flex flex-wrap gap-4">
                <div>
                    <div class="fs-4 fw-semibold font-monospace">{{ $nombreLicencesTotal }}</div>
                    <div class="text-body-secondary small">licence(s) au total</div>
                </div>
                <div>
                    <div class="fs-4 fw-semibold font-monospace text-danger">{{ $nombreLicencesEnDepassement }}</div>
                    <div class="text-body-secondary small">en dépassement</div>
                </div>
                <div>
                    <div class="fs-4 fw-semibold font-monospace text-warning-emphasis">{{ $nombreLicencesJamaisInstallees }}</div>
                    <div class="text-body-secondary small">jamais installée(s)</div>
                </div>
                <div>
                    <div class="fs-4 fw-semibold font-monospace text-success">{{ $nombreLicencesConformes }}</div>
                    <div class="text-body-secondary small">conforme(s)</div>
                </div>
                @if ($nombreLicencesEnDepassement + $nombreLicencesJamaisInstallees > 0)
                    <a href="{{ request()->fullUrlWithQuery(['s' => array_merge((array) request('s', []), ['conformite' => 'anomalies'])]) }}"
                        class="btn btn-sm btn-outline-danger ms-auto align-self-center">
                        <i class="fa-light fa-triangle-exclamation"></i>
                        Voir les {{ $nombreLicencesEnDepassement + $nombreLicencesJamaisInstallees }} anomalie(s)
                    </a>
                @endif
            </div>
        </div><!-- .card -->

        <x-clients.listing-card :items="$clientsLogiciels" :action="route('admin.clients.logiciels.list', $client)" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.logiciels.list', $client)">
                @include('admin.clients.logiciels.partials.list-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>
    </div><!-- #clients-logiciels-list-content-wrapper -->

    {{-- Modale de création --}}
    @include('admin.clients.logiciels.partials.form-modal', [
        'client' => $client,
        'clientLogiciel' => $clientLogiciel,
        'logiciels' => $logiciels,
        'typesLicence' => $typesLicence,
        'useOld' => old('_modal') === 'create',
    ])

    {{-- Une modale de modification par licence affichée --}}
    @foreach ($clientsLogiciels as $clientLogicielLigne)
        @include('admin.clients.logiciels.partials.form-modal', [
            'client' => $client,
            'clientLogiciel' => $clientLogicielLigne,
            'logiciels' => $logiciels,
            'typesLicence' => $typesLicence,
            'useOld' => old('_modal') === 'edit-'.$clientLogicielLigne->id,
        ])
    @endforeach
@endsection

@if (old('_modal'))
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modalElement = document.getElementById('clients-logiciels-modal-' + @json(old('_modal')));

                if (modalElement) {
                    bootstrap.Modal.getOrCreateInstance(modalElement).show();
                }
            });
        </script>
    @endpush
@endif

@include('search-helpers::init-features')
