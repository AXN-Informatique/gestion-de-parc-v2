@extends('layouts.admin', [
    'title' => 'Modèles de postes',
    'titlePage' => 'Modèles de postes',
    'titlePageComplement' => 'Couples marque / type de poste / modèle proposés à la saisie des postes',
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.parameters.referentiel.modeles-postes.list')" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            title="Ajouter un modèle de poste"
            data-bs-toggle="modal"
            data-bs-target="#referentiel-modeles-postes-modal-create" />
        <x-btn-archives :url="route('admin.parameters.referentiel.modeles-postes.archives')">
            <x-slot:end-content>
                <span class="badge text-bg-light">{{ $modelesPostesArchives }}</span>
            </x-slot>
        </x-btn-archives>
    </div>
@endsection

@section('content')
    <div id="referentiel-modeles-postes-list-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.parameters.referentiel.modeles-postes.list')">
            @include('admin.parameters.referentiel.modeles-postes.partials.list-table')
        </x-search-helpers::advanced-search>

        @if ($modelesPostes instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $modelesPostes->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.parameters.referentiel.modeles-postes.list')"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $modelesPostes->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #referentiel-modeles-postes-list-content-wrapper -->

    {{-- Modale de création --}}
    @include('admin.parameters.referentiel.modeles-postes.partials.form-modal', [
        'modelePoste' => $modelePoste,
        'useOld' => old('_modal') === 'create',
    ])

    {{-- Une modale de modification par modèle affiché --}}
    @foreach ($modelesPostes as $modelePoste)
        @include('admin.parameters.referentiel.modeles-postes.partials.form-modal', [
            'modelePoste' => $modelePoste,
            'useOld' => old('_modal') === 'edit-'.$modelePoste->id,
        ])
    @endforeach
@endsection

@if (old('_modal'))
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modalElement = document.getElementById('referentiel-modeles-postes-modal-' + @json(old('_modal')));

                if (modalElement) {
                    bootstrap.Modal.getOrCreateInstance(modalElement).show();
                }
            });
        </script>
    @endpush
@endif

@include('search-helpers::init-features')
