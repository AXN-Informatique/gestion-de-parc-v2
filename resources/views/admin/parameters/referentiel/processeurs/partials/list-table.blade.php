<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="nom">Nom</th>
                <th scope="col" data-sortable-column="compatible_windows_11">Compatible Windows 11</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>

            {{-- Recherche avancée --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td>
                    <input type="text" name="s[nom]" value="{{ $search['nom'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td>
                    <select name="s[compatible_windows_11]" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="0" @selected(($search['compatible_windows_11'] ?? '0') == '0')>Tous</option>
                        <option value="1" @selected(($search['compatible_windows_11'] ?? '') == '1')>Compatibles uniquement</option>
                        <option value="2" @selected(($search['compatible_windows_11'] ?? '') == '2')>Non compatibles uniquement</option>
                    </select>
                </td>
                <td></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($processeurs as $processeur)
                <tr>
                    <td><span class="listing-card__name" title="{{ $processeur->nom }}">{!! highlight_search($processeur->nom, $search, 'nom') !!}</span></td>
                    <td>
                        @if ($processeur->compatible_windows_11)
                            <i class="fa-light fa-check text-success" title="Compatible Windows 11"></i>
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-edit :hide-text="true"
                                :title="'Modifier '.e($processeur->nom)"
                                data-bs-toggle="modal"
                                data-bs-target="#referentiel-processeurs-modal-edit-{{ $processeur->id }}" />
                            <x-btn-archive :hide-text="true"
                                :url="route('admin.parameters.referentiel.processeurs.archive', $processeur)"
                                :form-id="'processeur-'.$processeur->id"
                                :title="'Archiver '.e($processeur->nom)"
                                :confirm="'Archiver le processeur « '.e($processeur->nom).' » ? Il ne sera plus proposé à la saisie.'" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="text-center text-body-secondary">Aucun processeur.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
