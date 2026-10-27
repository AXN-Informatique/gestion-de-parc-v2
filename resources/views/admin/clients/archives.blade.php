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
        <div class="card clients-list">
            <x-search-helpers::advanced-search :action="route('admin.clients.archives')">
                @include('admin.clients.partials.archives-table')
            </x-search-helpers::advanced-search>

            @if ($clients instanceof \Illuminate\Contracts\Pagination\Paginator)
                <div class="table-footer">
                    <div class="clients-list__footer-start">
                        @if ($perPageSelect && $clients->total() > min($perPageSelect))
                            <x-search-helpers::per-page-select
                                :action="route('admin.clients.archives')"
                                :options="$perPageSelect"
                                :current="$perPage" />
                        @endif
                        <span>Affichage de {{ $clients->firstItem() ?? 0 }} à {{ $clients->lastItem() ?? 0 }} sur {{ $clients->total() }}</span>
                    </div>
                    <div>
                        {!! $clients->links() !!}
                    </div>
                </div>
            @endif
        </div><!-- .clients-list -->

    </div><!-- #clients-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
