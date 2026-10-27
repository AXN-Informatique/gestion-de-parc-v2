@extends('layouts.admin', [
    'title' => 'Sites',
    'titlePage' => 'Sites',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.sites.list', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.sites.create', $client)"
            title="Ajouter un site" />
        <x-btn-archives :url="route('admin.clients.sites.archives', $client)">
            <x-slot:end-content>
                <span class="badge text-bg-light">{{ $sitesArchives }}</span>
            </x-slot>
        </x-btn-archives>
        <a href="{!! route('admin.clients.edit', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <div id="clients-sites-list-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.clients.sites.list', $client)">
            @include('admin.clients.sites.partials.list-table')
        </x-search-helpers::advanced-search>

        @if ($sites instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $sites->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.clients.sites.list', $client)"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $sites->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #clients-sites-list-content-wrapper -->
@endsection

@include('search-helpers::init-features')
