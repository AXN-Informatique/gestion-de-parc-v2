<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="nom">Nom</th>
                <th scope="col" data-sortable-column="editeur_libelle">Éditeur</th>
                <th scope="col">Description</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>

            {{-- Recherche avancée --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td>
                    <input type="text" name="s[nom]" value="{{ $search['nom'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td>
                    <select name="s[editeur_id]" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Tous</option>
                        @foreach ($editeurs as $editeurId => $editeurLibelle)
                            <option value="{{ $editeurId }}" @selected(($search['editeur_id'] ?? '') == $editeurId)>
                                {{ $editeurLibelle }}
                            </option>
                        @endforeach
                    </select>
                </td>
                <td colspan="2"></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($logiciels as $logiciel)
                <tr>
                    <td><span class="listing-card__name" title="{{ $logiciel->nom }}">{!! highlight_search($logiciel->nom, $search, 'nom') !!}</span></td>
                    <td>{{ $logiciel->editeur_libelle ?: '—' }}</td>
                    <td class="text-body-secondary small">{{ Str::limit((string) $logiciel->description, 120) }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-edit :hide-text="true"
                                :title="'Modifier '.e($logiciel->nom)"
                                data-bs-toggle="modal"
                                data-bs-target="#referentiel-logiciels-modal-edit-{{ $logiciel->id }}" />
                            <x-btn-archive :hide-text="true"
                                :url="route('admin.parameters.referentiel.logiciels.archive', $logiciel)"
                                :form-id="'logiciel-'.$logiciel->id"
                                :title="'Archiver '.e($logiciel->nom)"
                                :confirm="'Archiver le logiciel « '.e($logiciel->nom).' » ? Il ne sera plus proposé à la saisie.'" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center text-body-secondary">Aucun logiciel.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
