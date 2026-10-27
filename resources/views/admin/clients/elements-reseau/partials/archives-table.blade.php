<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="libelle">Libellé</th>
                <th scope="col">Caractéristiques</th>
                <th scope="col" data-sortable-column="adresse_ip">Adresse IP</th>
                <th scope="col" data-sortable-column="deleted_at">Archivé le</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>

            {{-- Recherche avancée --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td>
                    <input type="text" name="s[libelle]" value="{{ $search['libelle'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td></td>
                <td>
                    <input type="text" name="s[adresse_ip]" value="{{ $search['adresse_ip'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td colspan="2"></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($elementsReseau as $elementReseau)
                <tr class="text-body-secondary">
                    <td><span class="listing-card__name" title="{{ $elementReseau->libelle }}">{!! highlight_search($elementReseau->libelle, $search, 'libelle') !!}</span></td>
                    {{-- Donnée chiffrée : comme le legacy, qui la masquait par
                         défaut derrière un bouton « Afficher les données de la
                         liste », elle n'est lisible que sur la fiche. --}}
                    <td>
                        @if (filled($elementReseau->caracteristiques))
                            <i class="fa-light fa-shield-halved" title="Caractéristiques renseignées (chiffrées)"></i>
                            <span>Renseignées</span>
                        @endif
                    </td>
                    <td>{!! highlight_search($elementReseau->adresse_ip, $search, 'adresse_ip') !!}</td>
                    <td class="text-nowrap listing-card__date">{{ $elementReseau->deleted_at?->isoFormat('LLL') }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-restore
                                :url="route('admin.clients.elements-reseau.restore', [$client, $elementReseau])"
                                :form-id="'element-reseau-'.$elementReseau->id"
                                :title="'Restaurer '.e($elementReseau->libelle)" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-body-secondary">Aucun élément réseau archivé.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
