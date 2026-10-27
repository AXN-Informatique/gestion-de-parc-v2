@extends('layouts.admin', [
    'title' => 'Services internes archivés',
    'titlePage' => 'Services internes archivés',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.services.archives', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.clients.services.list', ['client' => $client] + session('clients-services-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="clients-services-archives-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.clients.services.archives', $client)">
            @include('admin.clients.services.partials.archives-table')
        </x-search-helpers::advanced-search>

        @if ($services instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $services->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.clients.services.archives', $client)"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $services->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #clients-services-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
