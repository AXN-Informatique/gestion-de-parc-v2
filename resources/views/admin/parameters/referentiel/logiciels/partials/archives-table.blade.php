<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="nom">Nom</th>
                <th scope="col" data-sortable-column="editeur_libelle">Éditeur</th>
                <th scope="col">Description</th>
                <th scope="col" data-sortable-column="deleted_at">Archivé le</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>

            {{-- Recherche avancée --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td>
                    <input type="text" name="s[nom]" value="{{ $search['nom'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td colspan="4"></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($logiciels as $logiciel)
                <tr class="text-body-secondary">
                    <td><span class="listing-card__name" title="{{ $logiciel->nom }}">{!! highlight_search($logiciel->nom, $search, 'nom') !!}</span></td>
                    <td>{{ $logiciel->editeur_libelle ?: '—' }}</td>
                    <td class="small">{{ Str::limit((string) $logiciel->description, 120) }}</td>
                    <td class="text-nowrap listing-card__date">{{ $logiciel->deleted_at?->isoFormat('LLL') }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-restore :hide-text="true"
                                :url="route('admin.parameters.referentiel.logiciels.restore', $logiciel)"
                                :form-id="'logiciel-'.$logiciel->id"
                                :title="'Restaurer '.e($logiciel->nom)" />
                            @can('remplacer', $logiciel)
                                <a href="{!! route('admin.parameters.referentiel.logiciels.replace', $logiciel) !!}"
                                    class="btn btn-outline-danger" data-bs-toggle="tooltip"
                                    title="Remplacer et supprimer {{ $logiciel->nom }}">
                                    <i class="fa-light fa-arrow-right-arrow-left"></i>
                                    <span class="visually-hidden">Remplacer et supprimer</span>
                                </a>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-body-secondary">Aucun logiciel archivé.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
