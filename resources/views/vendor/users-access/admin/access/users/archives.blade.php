@extends(config('users-access.view_layout'), [
    'title' => trans('users-access::users.title.archives'),
    'titlePageComplement' => $users->isEmpty() ? null : trans('users-access::users.list.archives-summary', [
            'count' => $users->count(),
            'first' => $users->firstItem(),
            'last' => $users->lastItem(),
            'total' => $users->total(),
        ]),
])

@push('styles')
    <link rel="stylesheet" href="{!! mix('assets/css/users-access-users.css') !!}">
@endpush

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route(users_access_route_name('access.users.archives'))" />
@endsection

@section('context-zone-second')
    <div class="text-end">
        <div class="btn-group" role="group">
            @includeIf('users-access::admin.access.users.hook.start-actions-buttons')
            @include('users-access::admin.access.users.partials.btn.back-list')
            @includeIf('users-access::admin.access.users.hook.end-actions-buttons')
        </div>
    </div>
@endsection

@section('content')
    <div class="users-index-content-wrapper">
        @if ($users->isEmpty())
            <div class="card">
                <div class="card-body">
                    <em class="lead">{{ trans('users-access::users.list.empty') }}</em>
                </div>
            </div>
        @else
            <x-clients.listing-card :items="$users" :action="route(users_access_route_name('access.users.archives'))" :per-page-select="$perPageSelect" :per-page="$perPage ?? null">
                <x-search-helpers::advanced-search :action="route(users_access_route_name('access.users.archives'))">
                    @include('users-access::admin.access.users.partials.archives-table')
                </x-search-helpers::advanced-search>
            </x-clients.listing-card>
        @endif
    </div><!-- .users-index-content-wrapper -->
@endsection

@include('search-helpers::init-features')
