@extends('layouts.admin', [
    'title' => 'Éléments de listes archivés',
    'titlePage' => 'Éléments de listes archivés',
    'titlePageComplement' => 'Éléments retirés de la saisie, restaurables à tout moment',
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.parameters.referentiel.listes.archives')" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.parameters.referentiel.listes.list', session('referentiel-listes-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="referentiel-listes-archives-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.parameters.referentiel.listes.archives')">
            @include('admin.parameters.referentiel.listes.partials.archives-table')
        </x-search-helpers::advanced-search>

        @if ($listes instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $listes->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.parameters.referentiel.listes.archives')"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $listes->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #referentiel-listes-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
