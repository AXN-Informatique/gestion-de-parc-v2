@extends('layouts.admin', [
    'title' => 'Logiciels',
    'titlePage' => 'Logiciels',
    'titlePageComplement' => 'Catalogue des logiciels commun à tous les clients',
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.parameters.referentiel.logiciels.list')" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            title="Ajouter un logiciel"
            data-bs-toggle="modal"
            data-bs-target="#referentiel-logiciels-modal-create" />
        <x-btn-archives :url="route('admin.parameters.referentiel.logiciels.archives')">
            <x-slot:end-content>
                <span class="badge text-bg-light">{{ $logicielsArchives }}</span>
            </x-slot>
        </x-btn-archives>
    </div>
@endsection

@section('content')
    <div id="referentiel-logiciels-list-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.parameters.referentiel.logiciels.list')">
            @include('admin.parameters.referentiel.logiciels.partials.list-table')
        </x-search-helpers::advanced-search>

        @if ($logiciels instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $logiciels->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.parameters.referentiel.logiciels.list')"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $logiciels->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #referentiel-logiciels-list-content-wrapper -->

    {{-- Modale de création --}}
    @include('admin.parameters.referentiel.logiciels.partials.form-modal', [
        'logiciel' => $logiciel,
        'useOld' => old('_modal') === 'create',
    ])

    {{-- Une modale de modification par logiciel affiché --}}
    @foreach ($logiciels as $logiciel)
        @include('admin.parameters.referentiel.logiciels.partials.form-modal', [
            'logiciel' => $logiciel,
            'useOld' => old('_modal') === 'edit-'.$logiciel->id,
        ])
    @endforeach
@endsection

@if (old('_modal'))
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modalElement = document.getElementById('referentiel-logiciels-modal-' + @json(old('_modal')));

                if (modalElement) {
                    bootstrap.Modal.getOrCreateInstance(modalElement).show();
                }
            });
        </script>
    @endpush
@endif

@include('search-helpers::init-features')
