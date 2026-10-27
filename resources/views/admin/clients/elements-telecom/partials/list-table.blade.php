<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="libelle">Nom de l’élément télécom</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>

            {{-- Recherche avancée --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td>
                    <input type="text" name="s[libelle]" value="{{ $search['libelle'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($elementsTelecom as $elementTelecom)
                <tr>
                    <td>
                        <a href="{!! route('admin.clients.elements-telecom.edit', [$client, $elementTelecom]) !!}" class="table-title listing-card__name" title="{{ $elementTelecom->libelle }}">
                            {!! highlight_search($elementTelecom->libelle, $search, 'libelle') !!}
                        </a>
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-edit
                                :url="route('admin.clients.elements-telecom.edit', [$client, $elementTelecom])"
                                :title="'Modifier '.e($elementTelecom->libelle)" />
                            <x-btn-archive
                                :url="route('admin.clients.elements-telecom.archive', [$client, $elementTelecom])"
                                :form-id="'element-telecom-'.$elementTelecom->id"
                                :title="'Archiver '.e($elementTelecom->libelle)"
                                :confirm="'Archiver l’élément télécom « '.e($elementTelecom->libelle).' » ? Il ne sera plus proposé à la saisie.'" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="2" class="text-center text-body-secondary">Aucun élément télécom.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
