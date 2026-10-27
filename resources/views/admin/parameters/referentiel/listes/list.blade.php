@extends('layouts.admin', [
    'title' => 'Listes du référentiel',
    'titlePage' => 'Listes du référentiel',
    'titlePageComplement' => 'Valeurs partagées par les fiches de parc (marques, types de postes, systèmes d’exploitation…)',
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.parameters.referentiel.listes.list')" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            title="Ajouter un élément de liste"
            data-bs-toggle="modal"
            data-bs-target="#referentiel-listes-modal-create" />
        <x-btn-archives :url="route('admin.parameters.referentiel.listes.archives')">
            <x-slot:end-content>
                <span class="badge text-bg-light">{{ $listesArchives }}</span>
            </x-slot>
        </x-btn-archives>
    </div>
@endsection

@section('content')
    <div id="referentiel-listes-list-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.parameters.referentiel.listes.list')">
            @include('admin.parameters.referentiel.listes.partials.list-table')
        </x-search-helpers::advanced-search>

        @if ($listes instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $listes->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.parameters.referentiel.listes.list')"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $listes->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #referentiel-listes-list-content-wrapper -->

    {{-- Modale de création --}}
    @include('admin.parameters.referentiel.listes.partials.form-modal', [
        'liste' => $liste,
        'useOld' => old('_modal') === 'create',
    ])

    {{-- Une modale de modification par élément affiché --}}
    @foreach ($listes as $liste)
        @include('admin.parameters.referentiel.listes.partials.form-modal', [
            'liste' => $liste,
            'useOld' => old('_modal') === 'edit-'.$liste->id,
        ])
    @endforeach
@endsection

@if (old('_modal'))
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modalElement = document.getElementById('referentiel-listes-modal-' + @json(old('_modal')));

                if (modalElement) {
                    bootstrap.Modal.getOrCreateInstance(modalElement).show();
                }
            });
        </script>
    @endpush
@endif

@include('search-helpers::init-features')
