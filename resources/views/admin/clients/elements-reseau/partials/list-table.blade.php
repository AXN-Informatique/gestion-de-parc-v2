<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="libelle">Libellé</th>
                <th scope="col">Caractéristiques</th>
                <th scope="col" data-sortable-column="adresse_ip">Adresse IP</th>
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
                <td></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($elementsReseau as $elementReseau)
                <tr>
                    <td>
                        <a href="{!! route('admin.clients.elements-reseau.edit', [$client, $elementReseau]) !!}" class="table-title listing-card__name" title="{{ $elementReseau->libelle }}">
                            {!! highlight_search($elementReseau->libelle, $search, 'libelle') !!}
                        </a>
                    </td>
                    {{-- Donnée chiffrée : comme le legacy, qui la masquait par
                         défaut derrière un bouton « Afficher les données de la
                         liste », elle n'est lisible que sur la fiche. --}}
                    <td>
                        @if (filled($elementReseau->caracteristiques))
                            <i class="fa-light fa-shield-halved text-body-secondary" title="Caractéristiques renseignées (chiffrées)"></i>
                            <span class="text-body-secondary">Renseignées</span>
                        @endif
                    </td>
                    <td>{!! highlight_search($elementReseau->adresse_ip, $search, 'adresse_ip') !!}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-edit
                                :url="route('admin.clients.elements-reseau.edit', [$client, $elementReseau])"
                                :title="'Modifier '.e($elementReseau->libelle)" />
                            <x-btn-archive
                                :url="route('admin.clients.elements-reseau.archive', [$client, $elementReseau])"
                                :form-id="'element-reseau-'.$elementReseau->id"
                                :title="'Archiver '.e($elementReseau->libelle)"
                                :confirm="'Archiver l’élément réseau « '.e($elementReseau->libelle).' » ? Il ne sera plus proposé à la saisie.'" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center text-body-secondary">Aucun élément réseau.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
