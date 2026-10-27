@extends('layouts.admin', [
    'title' => 'Modèles de postes archivés',
    'titlePage' => 'Modèles de postes archivés',
    'titlePageComplement' => 'Modèles retirés de la saisie, restaurables à tout moment',
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.parameters.referentiel.modeles-postes.archives')" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.parameters.referentiel.modeles-postes.list', session('referentiel-modeles-postes-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="referentiel-modeles-postes-archives-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.parameters.referentiel.modeles-postes.archives')">
            @include('admin.parameters.referentiel.modeles-postes.partials.archives-table')
        </x-search-helpers::advanced-search>

        @if ($modelesPostes instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $modelesPostes->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.parameters.referentiel.modeles-postes.archives')"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $modelesPostes->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #referentiel-modeles-postes-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
