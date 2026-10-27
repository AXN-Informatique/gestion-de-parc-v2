@extends(config('users-access.view_layout'), [
    'title' => trans('users-access::users.title.list'),
    'titlePageComplement' => $users->isEmpty() ? null : trans('users-access::users.list.summary', [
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
    <x-search-helpers::simple-search :action="route(users_access_route_name('access.users.list'))" />
@endsection

@section('context-zone-second')
    <div class="text-end">
        <div class="btn-group" role="group">
            @includeIf('users-access::admin.access.users.hook.start-actions-buttons')
            @include('users-access::admin.access.users.partials.btn.create')
            @include('users-access::admin.access.users.partials.btn.archives')
            @includeIf('users-access::admin.access.users.hook.end-actions-buttons')
        </div>
    </div>
@endsection

@section('content')
    <div class="users-list-content-wrapper">
        @if ($users->isEmpty())
            <div class="card">
                <div class="card-body">
                    <em class="lead">{{ trans('users-access::users.list.empty') }}</em>
                </div>
            </div>
        @else
            <x-clients.listing-card :items="$users" :action="route(users_access_route_name('access.users.list'))" :per-page-select="$perPageSelect" :per-page="$perPage ?? null">
                <x-search-helpers::advanced-search :action="route(users_access_route_name('access.users.list'))">
                    @includeIf('users-access::admin.access.users.hook.before-list-table')
                    @include('users-access::admin.access.users.partials.list-table')
                    @includeIf('users-access::admin.access.users.hook.after-list-table')
                </x-search-helpers::advanced-search>
            </x-clients.listing-card>
        @endif
    </div><!-- .users-list-content-wrapper -->
@endsection

@push('scripts')
    @include('users-access::partials.scripts')
@endpush

@include('search-helpers::init-features')
