<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="nom">Nom</th>
                <th scope="col" data-sortable-column="prenom">Prénom</th>
                <th scope="col">Service</th>
                <th scope="col" data-sortable-column="email">E-mail</th>
                <th scope="col" data-sortable-column="telephone">Téléphone</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>

            {{-- Recherche avancée --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td>
                    <input type="text" name="s[nom]" value="{{ $search['nom'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td>
                    <input type="text" name="s[prenom]" value="{{ $search['prenom'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td></td>
                <td>
                    <input type="text" name="s[email]" value="{{ $search['email'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td colspan="2"></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($utilisateurs as $utilisateur)
                <tr>
                    <td>
                        <a href="{!! route('admin.clients.utilisateurs.edit', [$client, $utilisateur]) !!}" class="table-title listing-card__name" title="{{ $utilisateur->nom }}">
                            {!! highlight_search($utilisateur->nom, $search, 'nom') !!}
                        </a>
                    </td>
                    <td>{!! highlight_search($utilisateur->prenom, $search, 'prenom') !!}</td>
                    <td>{{ $utilisateur->service?->nom }}</td>
                    <td>{!! highlight_search($utilisateur->email, $search, 'email') !!}</td>
                    <td>{{ $utilisateur->telephone }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-edit
                                :url="route('admin.clients.utilisateurs.edit', [$client, $utilisateur])"
                                :title="'Modifier '.e($utilisateur->nomComplet())" />
                            <x-btn-archive
                                :url="route('admin.clients.utilisateurs.archive', [$client, $utilisateur])"
                                :form-id="'utilisateur-'.$utilisateur->id"
                                :title="'Archiver '.e($utilisateur->nomComplet())"
                                :confirm="'Archiver l’utilisateur « '.e($utilisateur->nomComplet()).' » ? Il ne sera plus proposé à la saisie.'" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-body-secondary">Aucun utilisateur.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
