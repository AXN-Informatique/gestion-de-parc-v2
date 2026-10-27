<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="nom">Nom du site</th>
                <th scope="col" data-sortable-column="adresse">Adresse</th>
                <th scope="col" data-sortable-column="ville">CP / Ville</th>
                <th scope="col" data-sortable-column="deleted_at">Archivé le</th>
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
                <td colspan="2"></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($sites as $site)
                <tr class="text-body-secondary">
                    <td><span class="listing-card__name" title="{{ $site->nom }}">{!! highlight_search($site->nom, $search, 'nom') !!}</span></td>
                    <td>{{ $site->adresse }}</td>
                    <td>
                        {{ $site->code_postal }}
                        {!! highlight_search($site->ville, $search, 'ville') !!}
                    </td>
                    <td class="text-nowrap listing-card__date">{{ $site->deleted_at?->isoFormat('LLL') }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-restore
                                :url="route('admin.clients.sites.restore', [$client, $site])"
                                :form-id="'site-'.$site->id"
                                :title="'Restaurer '.e($site->nom)" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-body-secondary">Aucun site archivé.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
