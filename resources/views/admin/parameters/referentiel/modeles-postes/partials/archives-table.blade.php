<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="marque_libelle">Marque</th>
                <th scope="col" data-sortable-column="type_libelle">Type de poste</th>
                <th scope="col" data-sortable-column="modele">Modèle</th>
                <th scope="col" data-sortable-column="deleted_at">Archivé le</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>

            {{-- Recherche avancée --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td colspan="3">
                    <input type="text" name="s[modele]" value="{{ $search['modele'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td colspan="2"></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($modelesPostes as $modelePoste)
                <tr class="text-body-secondary">
                    <td>{{ $modelePoste->marque_libelle }}</td>
                    <td>{{ $modelePoste->type_libelle }}</td>
                    <td><span class="listing-card__name" title="{{ $modelePoste->modele }}">{!! highlight_search($modelePoste->modele, $search, 'modele') !!}</span></td>
                    <td class="text-nowrap listing-card__date">{{ $modelePoste->deleted_at?->isoFormat('LLL') }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-restore :hide-text="true"
                                :url="route('admin.parameters.referentiel.modeles-postes.restore', $modelePoste)"
                                :form-id="'modele-poste-'.$modelePoste->id"
                                title="Restaurer ce modèle de poste" />
                            @can('remplacer', $modelePoste)
                                <a href="{!! route('admin.parameters.referentiel.modeles-postes.replace', $modelePoste) !!}"
                                    class="btn btn-outline-danger" data-bs-toggle="tooltip"
                                    title="Remplacer et supprimer ce modèle de poste">
                                    <i class="fa-light fa-arrow-right-arrow-left"></i>
                                    <span class="visually-hidden">Remplacer et supprimer</span>
                                </a>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-body-secondary">Aucun modèle de poste archivé.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
