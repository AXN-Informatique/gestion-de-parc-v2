<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="nom">Nom</th>
                <th scope="col" data-sortable-column="compatible_windows_11">Compatible Windows 11</th>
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
                    <select name="s[compatible_windows_11]" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="0" @selected(($search['compatible_windows_11'] ?? '0') == '0')>Tous</option>
                        <option value="1" @selected(($search['compatible_windows_11'] ?? '') == '1')>Compatibles uniquement</option>
                        <option value="2" @selected(($search['compatible_windows_11'] ?? '') == '2')>Non compatibles uniquement</option>
                    </select>
                </td>
                <td colspan="2"></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($processeurs as $processeur)
                <tr class="text-body-secondary">
                    <td><span class="listing-card__name" title="{{ $processeur->nom }}">{!! highlight_search($processeur->nom, $search, 'nom') !!}</span></td>
                    <td>
                        @if ($processeur->compatible_windows_11)
                            <i class="fa-light fa-check text-success" title="Compatible Windows 11"></i>
                        @endif
                    </td>
                    <td class="text-nowrap listing-card__date">{{ $processeur->deleted_at?->isoFormat('LLL') }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-restore :hide-text="true"
                                :url="route('admin.parameters.referentiel.processeurs.restore', $processeur)"
                                :form-id="'processeur-'.$processeur->id"
                                :title="'Restaurer '.e($processeur->nom)" />
                            @can('remplacer', $processeur)
                                <a href="{!! route('admin.parameters.referentiel.processeurs.replace', $processeur) !!}"
                                    class="btn btn-outline-danger" data-bs-toggle="tooltip"
                                    title="Remplacer et supprimer {{ $processeur->nom }}">
                                    <i class="fa-light fa-arrow-right-arrow-left"></i>
                                    <span class="visually-hidden">Remplacer et supprimer</span>
                                </a>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center text-body-secondary">Aucun processeur archivé.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
