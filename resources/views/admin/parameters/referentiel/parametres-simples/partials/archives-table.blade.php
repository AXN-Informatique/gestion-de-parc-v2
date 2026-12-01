<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="libelle">Libellé</th>
                <th scope="col" data-sortable-column="deleted_at">Archivé le</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($elements as $element)
                <tr class="text-body-secondary">
                    <td><span class="listing-card__name" title="{{ $element->libelle }}">{!! highlight_search($element->libelle, $search) !!}</span></td>
                    <td class="text-nowrap listing-card__date">{{ $element->deleted_at?->isoFormat('LLL') }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-restore :hide-text="true"
                                :url="route('admin.parameters.referentiel.parametres-simples.restore', [$parametre, $element->id])"
                                :form-id="'parametre-simple-'.$element->id"
                                :title="'Restaurer '.e($element->libelle)" />
                            @can('remplacer', $element)
                                <a href="{!! route('admin.parameters.referentiel.parametres-simples.replace', [$parametre, $element->id]) !!}"
                                    class="btn btn-outline-danger" data-bs-toggle="tooltip"
                                    title="Remplacer et supprimer {{ $element->libelle }}">
                                    <i class="fa-light fa-arrow-right-arrow-left"></i>
                                    <span class="visually-hidden">Remplacer et supprimer</span>
                                </a>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="text-center text-body-secondary">Aucun élément archivé.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
