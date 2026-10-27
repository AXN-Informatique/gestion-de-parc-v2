@extends('layouts.admin', [
    'title' => 'Postes archivés',
    'titlePage' => 'Postes archivés',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.postes.archives', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.clients.postes.list', ['client' => $client] + session('clients-postes-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="clients-postes-archives-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.clients.postes.archives', $client)">
            @include('admin.clients.postes.partials.archives-table')
        </x-search-helpers::advanced-search>

        @if ($postes instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $postes->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.clients.postes.archives', $client)"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $postes->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #clients-postes-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
