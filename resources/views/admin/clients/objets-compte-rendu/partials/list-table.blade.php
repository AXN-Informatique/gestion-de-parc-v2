<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="libelle">Désignation</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>

            {{-- Recherche avancée --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td>
                    <input type="text" name="s[libelle]" value="{{ $search['libelle'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($objetsCompteRendu as $objetCompteRendu)
                <tr>
                    <td>
                        <a href="{!! route('admin.clients.objets-compte-rendu.edit', [$client, $objetCompteRendu]) !!}" class="table-title listing-card__name" title="{{ $objetCompteRendu->libelle }}">
                            {!! highlight_search($objetCompteRendu->libelle, $search, 'libelle') !!}
                        </a>
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-edit
                                :url="route('admin.clients.objets-compte-rendu.edit', [$client, $objetCompteRendu])"
                                :title="'Modifier '.e($objetCompteRendu->libelle)" />
                            <x-btn-archive
                                :url="route('admin.clients.objets-compte-rendu.archive', [$client, $objetCompteRendu])"
                                :form-id="'objet-compte-rendu-'.$objetCompteRendu->id"
                                :title="'Archiver '.e($objetCompteRendu->libelle)"
                                :confirm="'Archiver l’objet de compte-rendu « '.e($objetCompteRendu->libelle).' » ? Il ne sera plus proposé à la saisie.'" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="2" class="text-center text-body-secondary">Aucun objet de compte-rendu.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
