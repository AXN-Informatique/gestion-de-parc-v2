<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="libelle">Désignation</th>
                <th scope="col" data-sortable-column="deleted_at">Archivé le</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>

            {{-- Recherche avancée --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td>
                    <input type="text" name="s[libelle]" value="{{ $search['libelle'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td colspan="2"></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($objetsCompteRendu as $objetCompteRendu)
                <tr class="text-body-secondary">
                    <td><span class="listing-card__name" title="{{ $objetCompteRendu->libelle }}">{!! highlight_search($objetCompteRendu->libelle, $search, 'libelle') !!}</span></td>
                    <td class="text-nowrap listing-card__date">{{ $objetCompteRendu->deleted_at?->isoFormat('LLL') }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-restore
                                :url="route('admin.clients.objets-compte-rendu.restore', [$client, $objetCompteRendu])"
                                :form-id="'objet-compte-rendu-'.$objetCompteRendu->id"
                                :title="'Restaurer '.e($objetCompteRendu->libelle)" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="text-center text-body-secondary">Aucun objet de compte-rendu archivé.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
