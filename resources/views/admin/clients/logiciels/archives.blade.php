@extends('layouts.admin', [
    'title' => 'Licences archivées',
    'titlePage' => 'Licences archivées',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.logiciels.archives', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.clients.logiciels.list', ['client' => $client] + session('clients-logiciels-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="clients-logiciels-archives-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.clients.logiciels.archives', $client)">
            @include('admin.clients.logiciels.partials.archives-table')
        </x-search-helpers::advanced-search>

        @if ($clientsLogiciels instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $clientsLogiciels->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.clients.logiciels.archives', $client)"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $clientsLogiciels->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #clients-logiciels-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
