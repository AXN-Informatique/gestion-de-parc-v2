@extends('layouts.admin', [
    'title' => 'Imprimantes archivées',
    'titlePage' => 'Imprimantes archivées',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.imprimantes.archives', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.clients.imprimantes.list', ['client' => $client] + session('clients-imprimantes-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="clients-imprimantes-archives-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.clients.imprimantes.archives', $client)">
            @include('admin.clients.imprimantes.partials.archives-table')
        </x-search-helpers::advanced-search>

        @if ($imprimantes instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $imprimantes->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.clients.imprimantes.archives', $client)"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $imprimantes->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #clients-imprimantes-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
