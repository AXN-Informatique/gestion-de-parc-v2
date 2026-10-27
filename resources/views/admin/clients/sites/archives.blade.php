@extends('layouts.admin', [
    'title' => 'Sites archivés',
    'titlePage' => 'Sites archivés',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.sites.archives', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.clients.sites.list', ['client' => $client] + session('clients-sites-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="clients-sites-archives-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.clients.sites.archives', $client)">
            @include('admin.clients.sites.partials.archives-table')
        </x-search-helpers::advanced-search>

        @if ($sites instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $sites->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.clients.sites.archives', $client)"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $sites->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #clients-sites-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
