<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="famille">Famille</th>
                <th scope="col" data-sortable-column="libelle">Libellé</th>
                <th scope="col" data-sortable-column="code">Code</th>
                <th scope="col" data-sortable-column="ordre">Ordre</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>

            {{-- Recherche avancée --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td>
                    <select name="s[famille]" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Toutes</option>
                        @foreach ($familles as $valeur => $libelle)
                            <option value="{{ $valeur }}" @selected(($search['famille'] ?? '') === $valeur)>{{ $libelle }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <input type="text" name="s[libelle]" value="{{ $search['libelle'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td colspan="3"></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($listes as $liste)
                <tr>
                    <td>{{ $liste->famille->libelle() }}</td>
                    <td><span class="listing-card__name" title="{{ $liste->libelle }}">{!! highlight_search($liste->libelle, $search, 'libelle') !!}</span></td>
                    <td><code>{{ $liste->code }}</code></td>
                    <td>{{ $liste->ordre }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-edit :hide-text="true"
                                :title="'Modifier '.e($liste->libelle)"
                                data-bs-toggle="modal"
                                data-bs-target="#referentiel-listes-modal-edit-{{ $liste->id }}" />
                            <x-btn-archive :hide-text="true"
                                :url="route('admin.parameters.referentiel.listes.archive', $liste)"
                                :form-id="'liste-'.$liste->id"
                                :title="'Archiver '.e($liste->libelle)"
                                :confirm="'Archiver l’élément « '.e($liste->libelle).' » ? Il ne sera plus proposé à la saisie.'" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-body-secondary">Aucun élément de liste.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
