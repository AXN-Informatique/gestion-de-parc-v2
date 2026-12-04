<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="nom">Nom du site</th>
                <th scope="col" data-sortable-column="adresse">Adresse</th>
                <th scope="col" data-sortable-column="ville">CP / Ville</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>

            {{-- Recherche avancée --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td>
                    <input type="text" name="s[nom]" value="{{ $search['nom'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td></td>
                <td>
                    <input type="text" name="s[ville]" value="{{ $search['ville'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($sites as $site)
                <tr>
                    <td>
                        <a href="#" class="table-title listing-card__name" title="{{ $site->nom }}"
                            data-bs-toggle="modal" data-bs-target="#clients-sites-modal-edit-{{ $site->id }}">
                            {!! highlight_search($site->nom, $search, 'nom') !!}
                        </a>
                    </td>
                    <td>{{ $site->adresse }}</td>
                    <td>
                        {{ $site->code_postal }}
                        {!! highlight_search($site->ville, $search, 'ville') !!}
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-edit :hide-text="true"
                                :title="'Modifier '.e($site->nom)"
                                data-bs-toggle="modal"
                                data-bs-target="#clients-sites-modal-edit-{{ $site->id }}" />
                            <x-btn-archive
                                :url="route('admin.clients.sites.archive', [$client, $site])"
                                :form-id="'site-'.$site->id"
                                :title="'Archiver '.e($site->nom)"
                                :confirm="'Archiver le site « '.e($site->nom).' » ? Il ne sera plus proposé à la saisie.'" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center text-body-secondary">Aucun site.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
