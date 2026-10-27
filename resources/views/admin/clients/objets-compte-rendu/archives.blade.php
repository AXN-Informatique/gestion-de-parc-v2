@extends('layouts.admin', [
    'title' => 'Objets de compte-rendu archivés',
    'titlePage' => 'Objets de compte-rendu archivés',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.objets-compte-rendu.archives', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.clients.objets-compte-rendu.list', ['client' => $client] + session('objets-compte-rendu-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="objets-compte-rendu-archives-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.clients.objets-compte-rendu.archives', $client)">
            @include('admin.clients.objets-compte-rendu.partials.archives-table')
        </x-search-helpers::advanced-search>

        @if ($objetsCompteRendu instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $objetsCompteRendu->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.clients.objets-compte-rendu.archives', $client)"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $objetsCompteRendu->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #objets-compte-rendu-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
