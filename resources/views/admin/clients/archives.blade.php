@extends('layouts.admin', [
    'title' => 'Clients archivés',
    'titlePage' => 'Clients archivés',
    'titlePageComplement' => 'Clients retirés de la gestion courante, restaurables à tout moment',
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.archives')" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.clients.list', session('clients-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="clients-archives-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.clients.archives')">
            @include('admin.clients.partials.archives-table')
        </x-search-helpers::advanced-search>

        @if ($clients instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $clients->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.clients.archives')"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $clients->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #clients-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
