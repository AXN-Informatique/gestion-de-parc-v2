@extends('layouts.admin', [
    'title' => 'Éléments réseau',
    'titlePage' => 'Éléments réseau',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.elements-reseau.list', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.elements-reseau.create', $client)"
            title="Ajouter un élément réseau" />
        <x-btn-archives :url="route('admin.clients.elements-reseau.archives', $client)">
            <x-slot:end-content>
                <span class="badge text-bg-light">{{ $elementsReseauArchives }}</span>
            </x-slot>
        </x-btn-archives>
        <a href="{!! route('admin.clients.edit', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <div id="clients-elements-reseau-list-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.clients.elements-reseau.list', $client)">
            @include('admin.clients.elements-reseau.partials.list-table')
        </x-search-helpers::advanced-search>

        @if ($elementsReseau instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $elementsReseau->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.clients.elements-reseau.list', $client)"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $elementsReseau->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #clients-elements-reseau-list-content-wrapper -->
@endsection

@include('search-helpers::init-features')
