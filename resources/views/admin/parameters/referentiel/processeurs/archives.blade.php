@extends('layouts.admin', [
    'title' => 'Processeurs archivés',
    'titlePage' => 'Processeurs archivés',
    'titlePageComplement' => 'Processeurs retirés de la saisie, restaurables à tout moment',
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.parameters.referentiel.processeurs.archives')" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.parameters.referentiel.processeurs.list', session('referentiel-processeurs-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="referentiel-processeurs-archives-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.parameters.referentiel.processeurs.archives')">
            @include('admin.parameters.referentiel.processeurs.partials.archives-table')
        </x-search-helpers::advanced-search>

        @if ($processeurs instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $processeurs->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.parameters.referentiel.processeurs.archives')"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $processeurs->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #referentiel-processeurs-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
