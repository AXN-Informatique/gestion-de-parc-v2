<div class="table-responsive">
    <table class="table table-hover bg-white border with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="libelle">Nom de l’élément télécom</th>
                <th scope="col" data-sortable-column="deleted_at">Archivé le</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>

            {{-- Recherche avancée --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td>
                    <input type="text" name="s[libelle]" value="{{ $search['libelle'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td colspan="2"></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($elementsTelecom as $elementTelecom)
                <tr class="text-body-secondary">
                    <td>{!! highlight_search($elementTelecom->libelle, $search, 'libelle') !!}</td>
                    <td>{{ $elementTelecom->deleted_at?->isoFormat('LLL') }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-restore
                                :url="route('admin.clients.elements-telecom.restore', [$client, $elementTelecom])"
                                :form-id="'element-telecom-'.$elementTelecom->id"
                                :title="'Restaurer '.e($elementTelecom->libelle)" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="text-center text-body-secondary">Aucun élément télécom archivé.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
