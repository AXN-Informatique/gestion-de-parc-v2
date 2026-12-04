<div>
    <div class="offcanvas offcanvas-end client-domain-drawer" tabindex="-1" id="client-domain-drawer" aria-labelledby="client-domain-drawer-label">
        <div class="offcanvas-header border-bottom">
            <h2 class="offcanvas-title h5" id="client-domain-drawer-label">
                @if ($definition)
                    <i class="fa-light fa-{{ $definition['icone'] }}"></i> {{ $definition['label'] }}
                @endif
            </h2>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Fermer" wire:click="fermer"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column">
            @if ($definition)
                <div class="input-group input-group-sm mb-3">
                    {{-- Le chargement remplace la loupe dans l'addon : un addon masqué en
                         fin de groupe resterait le dernier enfant et décollerait le champ. --}}
                    <span class="input-group-text">
                        <i class="fa-light fa-magnifying-glass" wire:loading.remove wire:target="recherche"></i>
                        <span class="spinner-border spinner-border-sm" wire:loading wire:target="recherche" aria-hidden="true"></span>
                    </span>
                    <input type="search" class="form-control" wire:model.live.debounce.300ms="recherche"
                        placeholder="Rechercher par nom…">
                </div>

                <div class="table-responsive flex-grow-1">
                    <table class="table table-hover table-sm align-middle">
                        <thead>
                            <tr>
                                @foreach ($definition['colonnes'] as $libelle)
                                    <th scope="col">{{ $libelle }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($lignes as $ligne)
                                <tr>
                                    @foreach (array_keys($definition['colonnes']) as $cle)
                                        <td>{{ $ligne[$cle] }}</td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ count($definition['colonnes']) }}" class="text-center text-body-secondary">
                                        Aucun résultat.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="border-top pt-3 mt-auto small">
                    @if ($total > $lignes->count())
                        {{ $total - $lignes->count() }} de plus ·
                    @endif
                    <a href="{{ $definition['route'] }}">Ouvrir la liste complète</a>
                    <span class="text-body-secondary">(filtres avancés, export, pagination)</span>
                </div>
            @endif
        </div>
    </div>
</div>
