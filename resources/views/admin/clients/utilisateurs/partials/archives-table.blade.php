<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="nom">Nom</th>
                <th scope="col" data-sortable-column="prenom">Prénom</th>
                <th scope="col">Service</th>
                <th scope="col" data-sortable-column="email">E-mail</th>
                <th scope="col" data-sortable-column="deleted_at">Archivé le</th>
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
                <tr class="text-body-secondary">
                    <td><span class="listing-card__name" title="{{ $utilisateur->nom }}">{!! highlight_search($utilisateur->nom, $search, 'nom') !!}</span></td>
                    <td>{!! highlight_search($utilisateur->prenom, $search, 'prenom') !!}</td>
                    <td>{{ $utilisateur->service?->nom }}</td>
                    <td>{!! highlight_search($utilisateur->email, $search, 'email') !!}</td>
                    <td class="text-nowrap listing-card__date">{{ $utilisateur->deleted_at?->isoFormat('LLL') }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-restore
                                :url="route('admin.clients.utilisateurs.restore', [$client, $utilisateur])"
                                :form-id="'utilisateur-'.$utilisateur->id"
                                :title="'Restaurer '.e($utilisateur->nomComplet())" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-body-secondary">Aucun utilisateur archivé.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
