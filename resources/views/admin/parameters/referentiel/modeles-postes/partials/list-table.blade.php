<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="marque_libelle">Marque</th>
                <th scope="col" data-sortable-column="type_libelle">Type de poste</th>
                <th scope="col" data-sortable-column="modele">Modèle</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>

            {{-- Recherche avancée --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td>
                    <select name="s[marque_id]" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Toutes</option>
                        @foreach ($marques as $id => $libelle)
                            <option value="{{ $id }}" @selected(($search['marque_id'] ?? '') == $id)>{{ $libelle }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <select name="s[type_poste_id]" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Tous</option>
                        @foreach ($typesPostes as $id => $libelle)
                            <option value="{{ $id }}" @selected(($search['type_poste_id'] ?? '') == $id)>{{ $libelle }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <input type="text" name="s[modele]" value="{{ $search['modele'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($modelesPostes as $modelePoste)
                <tr>
                    <td>{{ $modelePoste->marque_libelle }}</td>
                    <td>{{ $modelePoste->type_libelle }}</td>
                    <td><span class="listing-card__name" title="{{ $modelePoste->modele }}">{!! highlight_search($modelePoste->modele, $search, 'modele') !!}</span></td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-edit :hide-text="true"
                                title="Modifier ce modèle de poste"
                                data-bs-toggle="modal"
                                data-bs-target="#referentiel-modeles-postes-modal-edit-{{ $modelePoste->id }}" />
                            <x-btn-archive :hide-text="true"
                                :url="route('admin.parameters.referentiel.modeles-postes.archive', $modelePoste)"
                                :form-id="'modele-poste-'.$modelePoste->id"
                                title="Archiver ce modèle de poste"
                                :confirm="'Archiver le modèle « '.e($modelePoste->libelleComplet()).' » ? Il ne sera plus proposé à la saisie.'" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center text-body-secondary">Aucun modèle de poste.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
