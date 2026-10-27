@extends('layouts.admin', [
    'title' => 'Éléments réseau archivés',
    'titlePage' => 'Éléments réseau archivés',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.elements-reseau.archives', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.clients.elements-reseau.list', ['client' => $client] + session('clients-elements-reseau-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="clients-elements-reseau-archives-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.clients.elements-reseau.archives', $client)">
            @include('admin.clients.elements-reseau.partials.archives-table')
        </x-search-helpers::advanced-search>

        @if ($elementsReseau instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $elementsReseau->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.clients.elements-reseau.archives', $client)"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $elementsReseau->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #clients-elements-reseau-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
