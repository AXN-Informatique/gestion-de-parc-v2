<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="nom">Imprimante</th>
                <th scope="col" data-sortable-column="numero_serie">N° de série</th>
                <th scope="col">Site</th>
                <th scope="col" data-sortable-column="chemin_reseau">Chemin réseau</th>
                <th scope="col" data-sortable-column="deleted_at">Archivée le</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>

            {{-- Recherche avancée --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td>
                    <div class="d-flex flex-column gap-1">
                        <input type="text" name="s[nom]" value="{{ $search['nom'] ?? '' }}"
                            placeholder="Nom"
                            class="form-control form-control-sm search-input" />
                        <select name="s[modele_imprimante_id]" class="form-select form-select-sm select2" onchange="this.form.submit()">
                            <option value="">Tous les modèles</option>
                            @foreach ($modelesImprimantes as $modeleId => $modeleLibelle)
                                <option value="{{ $modeleId }}" @selected(($search['modele_imprimante_id'] ?? '') == $modeleId)>
                                    {{ $modeleLibelle }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </td>
                <td>
                    <input type="text" name="s[numero_serie]" value="{{ $search['numero_serie'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td>
                    <select name="s[site_id]" class="form-select form-select-sm select2" onchange="this.form.submit()">
                        <option value="">Tous</option>
                        @foreach ($sites as $siteId => $siteNom)
                            <option value="{{ $siteId }}" @selected(($search['site_id'] ?? '') == $siteId)>{{ $siteNom }}</option>
                        @endforeach
                    </select>
                </td>
                <td colspan="3"></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($imprimantes as $imprimante)
                <tr class="text-body-secondary">
                    <td>
                        <span class="fw-semibold listing-card__name" title="{{ $imprimante->nom }}">{!! highlight_search($imprimante->nom, $search, 'nom') !!}</span>
                        <div class="small">{{ $imprimante->modeleImprimante?->libelleComplet() ?: '—' }}</div>
                    </td>
                    <td>
                        @if ($imprimante->numero_serie)
                            {!! highlight_search($imprimante->numero_serie, $search, 'numero_serie') !!}
                        @else
                            <span class="fst-italic">— non renseigné</span>
                        @endif
                    </td>
                    <td>
                        @if ($imprimante->site?->nom)
                            {{ $imprimante->site->nom }}
                        @else
                            <span class="fst-italic">— non renseigné</span>
                        @endif
                    </td>
                    <td>
                        @if ($imprimante->chemin_reseau)
                            <span class="font-monospace small">{{ $imprimante->chemin_reseau }}</span>
                        @else
                            <span class="fst-italic">— non renseigné</span>
                        @endif
                    </td>
                    <td class="text-nowrap listing-card__date">{{ $imprimante->deleted_at?->isoFormat('LLL') }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-restore
                                :url="route('admin.clients.imprimantes.restore', [$client, $imprimante])"
                                :form-id="'imprimante-'.$imprimante->id"
                                :title="'Restaurer '.e($imprimante->nom)" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-body-secondary">Aucune imprimante archivée.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
