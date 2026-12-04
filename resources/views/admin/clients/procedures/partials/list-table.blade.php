<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="titre">Titre</th>
                <th scope="col">Visible client</th>
                <th scope="col" data-sortable-column="date_creation">Créée le</th>
                <th scope="col" data-sortable-column="date_revision">Révisée le</th>
                <th scope="col">Fichiers joints</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>

            {{-- Recherche avancée --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td>
                    <input type="text" name="s[titre]" value="{{ $search['titre'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td>
                    <select name="s[visible_client]" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="0" @selected(($search['visible_client'] ?? '0') == '0')>Toutes</option>
                        <option value="1" @selected(($search['visible_client'] ?? '') == '1')>Visibles seulement</option>
                        <option value="2" @selected(($search['visible_client'] ?? '') == '2')>Non visibles seulement</option>
                    </select>
                </td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($procedures as $procedure)
                <tr>
                    <td>
                        <a href="#" class="table-title listing-card__name" title="{{ $procedure->titre }}"
                            x-data x-on:click.prevent="$dispatch('modifier-procedure', { id: {{ $procedure->id }} })">
                            {!! highlight_search($procedure->titre, $search, 'titre') !!}
                        </a>
                    </td>
                    <td>
                        @if ($procedure->visible_client)
                            <span class="status-dot status-dot--success">Visible client</span>
                        @else
                            <span class="status-dot">Interne AXN</span>
                        @endif
                    </td>
                    <td class="text-nowrap listing-card__date">{{ $procedure->date_creation?->format('d/m/Y') ?: '—' }}</td>
                    <td class="text-nowrap listing-card__date">{{ $procedure->date_revision?->format('d/m/Y') ?: '—' }}</td>
                    <td>{{ $procedure->fichiers_count }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-edit :title="'Modifier '.e($procedure->titre)"
                                x-data x-on:click.prevent="$dispatch('modifier-procedure', { id: {{ $procedure->id }} })" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-body-secondary">Aucune procédure.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
