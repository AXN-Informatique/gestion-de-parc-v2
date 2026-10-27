@extends('layouts.admin', [
    'title' => 'Journal des connexions',
    'titlePage' => 'Journal des connexions',
    'titlePageComplement' => 'Accès à l’extranet client',
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.journal-connexions.list')" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        {{-- Les critères de recherche/tri courants sont repris dans l'URL pour que
             l'export corresponde exactement aux lignes affichées (« page » exclu :
             l'export n'est pas paginé). --}}
        <a href="{!! route('admin.clients.journal-connexions.export', request()->except('page')) !!}"
            class="btn btn-outline-secondary" title="Exporter les connexions affichées">
            <i class="fa-light fa-file-excel"></i> Exporter
        </a>
        <a href="{!! route('admin.clients.list') !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour aux clients
        </a>
    </div>
@endsection

@section('content')
    <div id="clients-journal-connexions-list-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.clients.journal-connexions.list')">
            @include('admin.clients.journal-connexions.partials.list-table')
        </x-search-helpers::advanced-search>

        @if ($connexions instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $connexions->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.clients.journal-connexions.list')"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $connexions->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #clients-journal-connexions-list-content-wrapper -->
@endsection

@include('search-helpers::init-features')
