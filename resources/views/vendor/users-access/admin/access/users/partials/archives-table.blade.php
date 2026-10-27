<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr>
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
                <th scope="col" data-sortable-column="deleted_at">
                    {!! trans('users-access::users.list.column.archived_at') !!}
                </th>
                <th scope="col">
                    <span class="visually-hidden">
                        {!! trans('users-access::users.list.column.text-end') !!}
                    </span>
                </th>
            </tr>

            <!-- Recherche avancée -->
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td>
                    <input type="text" name="s[username]"
                        value="{{ $search['username'] ?? null }}"
                        class="form-control form-control-sm search-input"
                    >
                </td>
                <td>
                    <input type="text" name="s[firstname]"
                        value="{{ $search['firstname'] ?? null }}"
                        class="form-control form-control-sm search-input"
                    >
                </td>
                <td>
                    <input type="text" name="s[lastname]"
                        value="{{ $search['lastname'] ?? null }}"
                        class="form-control form-control-sm search-input"
                    >
                </td>
                <td>
                    <input type="text" name="s[email]"
                        value="{{ $search['email'] ?? null }}"
                        class="form-control form-control-sm search-input"
                    >
                </td>
                <td>
                </td>
                <td>
                </td>
            </tr>
        </thead>
        <tbody>
            @foreach ($users as $user)
                <tr>
                    <th scope="row">
                        <img src="{{ avatar_url('xs', $user) }}" class="rounded-circle" alt="">
                        {!! highlight_search($user->username, $search, 'username') !!}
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
                           data-bs-toggle="tooltip"
                        >
                           {!! highlight_search($user->email, $search, 'email') !!}
                        </a>
                    </td>
                    <td>{{ $user->deleted_at->isoFormat('LLLL') }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm" role="group">
                            @include('users-access::admin.access.users.partials.btn.restore')
                            @include('users-access::admin.access.users.partials.btn.destroy')
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div><!-- .table-responsive -->
