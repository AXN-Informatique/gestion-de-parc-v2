@extends(config('users-access.view_layout'), [
    'title' => trans('users-access::roles.list.title')
])

@section('context-zone-second')
    <div class="text-end">
        <div class="btn-group" role="group">
            @includeIf('users-access::admin.access.roles.hook.start-actions-buttons')
            @include('users-access::admin.access.roles.partials.btn.create')
            @includeIf('users-access::admin.access.roles.hook.end-actions-buttons')
        </div>
    </div>
@endsection

@section('content')
    <div class="roles-list-content-wrapper">
        @if ($roles->isEmpty())
            <div class="well">
                <p>{{ trans('users-access::roles.list.empty') }}</p>
            </div>
        @else
            @includeIf('users-access::admin.access.roles.hook.before-list-table')
            <div class="card listing-card">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="thead-borderless">
                            <tr>
                                @includeIf('users-access::admin.access.roles.hook.start-table-head-columns')
                                <th scope="col">
                                    {!! trans('users-access::roles.list.column.display_name') !!}
                                </th>
                                <th scope="col" class="text-center">
                                    {!! trans('users-access::roles.list.column.permissions') !!}
                                </th>
                                <th scope="col" class="text-center">
                                    {!! trans('users-access::roles.list.column.users') !!}
                                </th>
                                <th scope="col" class="text-center">
                                    {!! trans('users-access::roles.list.column.superadministrable') !!}
                                </th>
                                <th scope="col" class="text-center">
                                    {!! trans('users-access::roles.list.column.system') !!}
                                </th>
                                @includeIf('users-access::admin.access.roles.hook.end-table-head-columns')
                                <th scope="col" class="text-end">
                                    <span class="visually-hidden">
                                        {!! trans('users-access::roles.list.column.actions') !!}
                                    </span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($roles as $role)
                                <tr>
                                    @includeIf('users-access::admin.access.roles.hook.start-table-row-columns')
                                    <th scope="row">
                                        @can('view', $role)
                                            <a href="{!! route(users_access_route_name('access.roles.show'), $role->id) !!}"
                                                title="{!! trans('users-access::roles.tooltip.show', ['name' => e($role->display_name)]) !!}"
                                                data-bs-toggle="tooltip">
                                                    {{ $role->display_name }}
                                            </a>
                                        @else
                                            {{ $role->display_name }}
                                        @endcan
                                    </td>
                                    <td class="text-center">
                                        <span @class([
                                                'badge', 'rounded-pill',
                                                'text-bg-secondary' => $role->permissions->count() === 0,
                                                'text-bg-primary' => $role->permissions->count() > 0,
                                            ])
                                            data-toggle="perms-popover"
                                            data-toggle-title="{!! trans('users-access::roles.list.column.permissions') !!}"
                                            data-toggle-content-element="#role_{!! $role->id !!}_perms">
                                                {!! $role->permissions->count() !!}
                                                <small class="fw-light"> / {{ $totalPermissions }}</small>
                                        </span>
                                        @push('extra-html')
                                            @include('users-access::admin.access.partials.popover.role-permissions')
                                        @endpush
                                    </td>
                                    <td class="text-center">
                                        @if ($role->users_count == 0)
                                            <span class="badge text-bg-secondary rounded-pill"
                                                data-bs-toggle="tooltip"
                                                title="{!! trans('users-access::roles.list.no_user', [
                                                    'name' => $role->display_name,
                                                ]) !!}">
                                                    0
                                            </span>
                                        @endif
                                        @can('viewAny', config('users-access.model_user'))
                                            <a href="{!! route(users_access_route_name('access.users.list'), ['as' => 1, 's' => ['role_name' => $role->name]]) !!}">
                                        @endcan
                                            @if ($role->users_count == 1)
                                                <span class="badge text-bg-info rounded-pill"
                                                    data-bs-toggle="tooltip"
                                                    title="{!! trans('users-access::roles.list.one_user', [
                                                        'name' => $role->display_name,
                                                    ]) !!}">
                                                        1
                                                </span>
                                            @elseif ($role->users_count > 1)
                                                <span class="badge text-bg-info rounded-pill"
                                                    data-bs-toggle="tooltip"
                                                    title="{!! trans('users-access::roles.list.n_users', [
                                                        'number' => $role->users_count,
                                                        'name' => $role->display_name,
                                                    ]) !!}">
                                                        {!! $role->users_count !!}
                                                </span>
                                            @endif
                                        @can('viewAny', config('users-access.model_user'))
                                            </a>
                                        @endcan
                                    </td>
                                    <td class="text-center">
                                        @include('users-access::admin.access.roles.partials.superadministrable-icon')
                                    </td>
                                    <td class="text-center">
                                        @include('users-access::admin.access.roles.partials.system-icon')
                                    </td>
                                    @includeIf('users-access::admin.access.roles.hook.end-table-row-columns')
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm" role="group">
                                            @includeIf('users-access::admin.access.roles.hook.start-row-actions')
                                            @include('users-access::admin.access.roles.partials.btn.show')
                                            <x-btn-edit
                                                :url="route(users_access_route_name('access.roles.edit'), $role->id)"
                                                :title="trans('users-access::roles.tooltip.edit', ['name' => e($role->display_name)])"
                                                :show="auth()->user()->can('update', $role)"
                                            />
                                            @include('users-access::admin.access.roles.partials.btn.delete')
                                            @includeIf('users-access::admin.access.roles.hook.end-row-actions')
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div><!-- .table-responsive -->
            </div><!-- .listing-card -->
            @includeIf('users-access::admin.access.roles.hook.after-list-table')
        @endif
    </div><!-- .roles-list-content-wrapper -->
@endsection

@push('scripts')
    @include('users-access::partials.scripts')
@endpush
