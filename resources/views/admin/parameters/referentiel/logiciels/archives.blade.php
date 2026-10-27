@extends('layouts.admin', [
    'title' => 'Logiciels archivés',
    'titlePage' => 'Logiciels archivés',
    'titlePageComplement' => 'Logiciels retirés du catalogue proposé à la saisie, restaurables à tout moment',
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.parameters.referentiel.logiciels.archives')" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.parameters.referentiel.logiciels.list', session('referentiel-logiciels-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="referentiel-logiciels-archives-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.parameters.referentiel.logiciels.archives')">
            @include('admin.parameters.referentiel.logiciels.partials.archives-table')
        </x-search-helpers::advanced-search>

        @if ($logiciels instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $logiciels->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.parameters.referentiel.logiciels.archives')"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $logiciels->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #referentiel-logiciels-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
