<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                @includeIf('users-access::admin.access.users.hook.start-table-head-columns')
                <th scope="col" data-sortable-column="username">
                    {!! trans('users-access::users.list.column.username') !!}
                </th>
                <th scope="col" data-sortable-column="firstname">
                    {!! trans('users-access::users.list.column.firstname') !!}
                </th>
                <th scope="col" data-sortable-column="lastname">
                    {!! trans('users-access::users.list.column.lastname') !!}
                </th>
                <th scope="col" data-sortable-column="email">
                    {!! trans('users-access::users.list.column.email') !!}
                </th>
                <th scope="col">
                    {!! trans('users-access::users.list.column.roles') !!}
                </th>
                @includeIf('users-access::admin.access.users.hook.end-table-head-columns')
                <th scope="col">
                    <span class="visually-hidden">
                        {!! trans('users-access::users.list.column.text-end') !!}
                    </span>
                </th>
            </tr>

            <!-- Recherche avancée -->
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                @includeIf('users-access::admin.access.users.hook.start-table-search-columns')
                <td>
                    <input type="text" name="s[username]" class="form-control form-control-sm search-input"
                        value="{{ $search['username'] ?? null }}">
                </td>
                <td>
                    <input type="text" name="s[firstname]" class="form-control form-control-sm search-input"
                        value="{{ $search['firstname'] ?? null }}">
                </td>
                <td>
                    <input type="text" name="s[lastname]" class="form-control form-control-sm search-input"
                        value="{{ $search['lastname'] ?? null }}">
                </td>
                <td>
                    <input type="text" name="s[email]" class="form-control form-control-sm search-input"
                        value="{{ $search['email'] ?? null }}">
                </td>
                <td>
                    <select name="s[role_name]" class="form-select form-select-sm"
                        onchange="this.form.submit()">
                        @foreach ($rolesForSearch as $roleName => $roleDisplayName)
                            <option value="{{ $roleName }}" @selected($roleName == ($search['role_name'] ?? ''))>
                                {{ $roleDisplayName }}
                            </option>
                        @endforeach
                    </select>
                </td>
                @includeIf('users-access::admin.access.users.hook.end-table-search-columns')
                <td></td>
            </tr>
        </thead>
        <tbody>
            @foreach ($users as $user)
                <tr>
                    @includeIf('users-access::admin.access.users.hook.start-table-row-columns')
                    <th scope="row">
                        <img src="{{ avatar_url('xs', $user) }}" class="rounded-circle" alt="">
                        @can('update', $user)
                            <a href="{{ route(users_access_route_name('access.users.edit'), $user->id) }}"
                               title="{!! trans('users-access::users.tooltip.edit', ['name' => e($user->name)]) !!}"
                               data-bs-toggle="tooltip">
                                {!! highlight_search($user->username, $search, 'username') !!}
                            </a>
                        @else
                            {!! highlight_search($user->username, $search, 'username') !!}
                        @endcan
                    </th>
                    <td>
                        {!! highlight_search($user->firstname, $search, 'firstname') !!}
                    </td>
                    <td>
                        {!! highlight_search($user->lastname, $search, 'lastname') !!}
                    </td>
                    <td>
                        <a href="mailto:{{ $user->email }}"
                           class="listing-card__name"
                           title="{!! trans('users-access::users.tooltip.email', ['name' => e($user->name)]) !!}"
                           data-bs-toggle="tooltip">
                            {!! highlight_search($user->email, $search, 'email') !!}
                        </a>
                    </td>
                    <td>
                        @if ($user->is_super_admin)
                            <p><em>{!! trans('users-access::users.super_administrator') !!}</em></p>
                        @else
                            <ul class="list-unstyled">
                                @foreach ($user->roles as $role)
                                    <li class="text-nowrap">
                                        {{ $role->display_name }}
                                        <sup
                                            data-toggle="perms-popover"
                                            data-toggle-title="{{ trans('users-access::users.permissions.title') }}"
                                            data-toggle-content-element="#role_{!! $role->id !!}_perms">
                                                <i class="fal fa-question text-info"></i>
                                        </sup>
                                    </li>
                                    @push('extra-html')
                                        @include('users-access::admin.access.partials.popover.role-permissions')
                                    @endpush
                                @endforeach
                            </ul>
                        @endif
                    </td>
                    @includeIf('users-access::admin.access.users.hook.end-table-row-columns')
                    <td class="text-end">
                        <div class="btn-group btn-group-sm" role="group">
                            @includeIf('users-access::admin.access.users.hook.start-row-actions')
                            @include('users-access::admin.access.users.partials.btn.edit')
                            @include('users-access::admin.access.users.partials.btn.impersonate')
                            @include('users-access::admin.access.users.partials.btn.archive')
                            @includeIf('users-access::admin.access.users.hook.end-row-actions')
                        </div><!-- .btn-group -->
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div><!-- .table-responsive -->
