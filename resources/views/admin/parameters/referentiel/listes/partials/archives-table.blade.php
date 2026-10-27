<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="famille">Famille</th>
                <th scope="col" data-sortable-column="libelle">Libellé</th>
                <th scope="col" data-sortable-column="code">Code</th>
                <th scope="col" data-sortable-column="ordre">Ordre</th>
                <th scope="col" data-sortable-column="deleted_at">Archivé le</th>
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
                <td colspan="4"></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($listes as $liste)
                <tr class="text-body-secondary">
                    <td>{{ $liste->famille->libelle() }}</td>
                    <td><span class="listing-card__name" title="{{ $liste->libelle }}">{!! highlight_search($liste->libelle, $search, 'libelle') !!}</span></td>
                    <td><code>{{ $liste->code }}</code></td>
                    <td>{{ $liste->ordre }}</td>
                    <td class="text-nowrap listing-card__date">{{ $liste->deleted_at?->isoFormat('LLL') }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-restore :hide-text="true"
                                :url="route('admin.parameters.referentiel.listes.restore', $liste)"
                                :form-id="'liste-'.$liste->id"
                                :title="'Restaurer '.e($liste->libelle)" />
                            @can('remplacer', $liste)
                                <a href="{!! route('admin.parameters.referentiel.listes.replace', $liste) !!}"
                                    class="btn btn-outline-danger" data-bs-toggle="tooltip"
                                    title="Remplacer et supprimer {{ $liste->libelle }}">
                                    <i class="fa-light fa-arrow-right-arrow-left"></i>
                                    <span class="visually-hidden">Remplacer et supprimer</span>
                                </a>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-body-secondary">Aucun élément de liste archivé.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
