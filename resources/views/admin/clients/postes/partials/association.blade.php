{{--
    Bloc d'association d'un catalogue au poste : sélecteur à étiquettes
    (resources/js/admin/setup/tag-picker.js, styles horizon/components/_fiche-poste.scss).

    Attend : $titre, $icone, $action, $items (id => libellé), $selectionnes (ids),
    $identifiant (préfixe des id HTML), et éventuellement $description,
    $messageVide et $bascule (['name' => 'locale[]', 'libelle' => 'Locale',
    'actifs' => ids]) pour un indicateur par élément.

    Le POST est inchangé : un champ caché ids[] par élément retenu (et
    $bascule['name'] par élément dont la bascule est active).

    Les libellés « Catégorie - Élément » sont découpés par App\View\CatalogueCategorise :
    on choisit la catégorie, puis les éléments.
--}}
@php
    $catalogue = \App\View\CatalogueCategorise::depuis($items);
    $selectionnes = array_map(strval(...), $selectionnes);
    $bascule ??= null;
    $actifs = $bascule !== null ? array_map(strval(...), $bascule['actifs']) : [];
    $entreesRetenues = array_values(array_filter(
        $catalogue['entrees'],
        fn (array $entree): bool => in_array($entree['id'], $selectionnes, true),
    ));
    $donneesSelecteur = [
        'name' => 'ids[]',
        'categorise' => $catalogue['categorise'],
        'categories' => $catalogue['categories'],
        'entrees' => $catalogue['entrees'],
        'selection' => $selectionnes,
        'bascule' => $bascule !== null ? [
            'name' => $bascule['name'],
            'libelle' => $bascule['libelle'],
            'actifs' => $actifs,
        ] : null,
    ];
@endphp
<section class="card poste-assoc" id="poste-{{ $identifiant }}" aria-labelledby="poste-{{ $identifiant }}-titre" data-tag-picker-card>
    <div class="card-header">
        <h2 class="card-title poste-assoc__title" id="poste-{{ $identifiant }}-titre">
            <i class="fa-light fa-{{ $icone }}" aria-hidden="true"></i>
            {{ $titre }}
            <span class="poste-assoc__count" data-tag-picker-count>{{ count($entreesRetenues) }}</span>
        </h2>
    </div>
    <div class="card-body">
        @isset ($description)
            <p class="poste-assoc__hint">{{ $description }}</p>
        @endisset

        @if ($catalogue['entrees'] === [])
            <p class="poste-assoc__empty mb-0">{{ $messageVide ?? 'Aucun élément disponible.' }}</p>
        @else
            <form action="{{ $action }}" method="POST" accept-charset="UTF-8" novalidate class="tag-picker" data-tag-picker>
                @csrf
                @method('PUT')

                <script type="application/json" data-tag-picker-data>@json($donneesSelecteur)</script>

                <div @class(['tag-picker__controls', 'tag-picker__controls--split' => $catalogue['categorise']])>
                    @if ($catalogue['categorise'])
                        <div class="tag-picker__field">
                            <label for="{{ $identifiant }}-categorie" id="{{ $identifiant }}-categorie-label" class="form-label">Catégorie</label>
                            <select id="{{ $identifiant }}-categorie" class="form-select form-select-sm"
                                data-tom-select="off" data-tag-picker-categorie
                                data-tag-picker-label="{{ $identifiant }}-categorie-label">
                                <option value="">Choisir une catégorie…</option>
                                @foreach ($catalogue['categories'] as $categorie)
                                    <option value="{{ $categorie }}">{{ $categorie }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="tag-picker__field">
                        <label for="{{ $identifiant }}-elements" id="{{ $identifiant }}-elements-label" class="form-label">
                            {{ $catalogue['categorise'] ? 'Éléments' : 'Ajouter' }}
                        </label>
                        <select id="{{ $identifiant }}-elements" class="form-select form-select-sm" multiple
                            data-tom-select="off" data-tag-picker-elements
                            data-tag-picker-label="{{ $identifiant }}-elements-label"></select>
                    </div>
                </div><!-- .tag-picker__controls -->

                {{-- Rendu serveur de l'état initial (remplacé par le script) --}}
                <ul class="tag-picker__tags" data-tag-picker-tags aria-label="{{ $titre }} rattachés">
                    @foreach ($entreesRetenues as $entree)
                        <li class="tag-picker__tag" data-id="{{ $entree['id'] }}">
                            @if ($catalogue['categorise'])
                                <span class="tag-picker__tag-category">{{ $entree['categorie'] }}</span>
                            @endif
                            <span class="tag-picker__tag-label">{{ $entree['libelle'] }}</span>
                            <input type="hidden" name="ids[]" value="{{ $entree['id'] }}" />
                            @if ($bascule !== null && in_array($entree['id'], $actifs, true))
                                <input type="hidden" name="{{ $bascule['name'] }}" value="{{ $entree['id'] }}" />
                            @endif
                        </li>
                    @endforeach
                </ul>
                <p class="tag-picker__empty" data-tag-picker-empty @if ($entreesRetenues !== []) hidden @endif>
                    Aucun élément rattaché.
                </p>

                <div class="tag-picker__footer">
                    <span class="tag-picker__status" data-tag-picker-status role="status"></span>
                    <button type="submit" class="btn btn-outline-primary btn-sm" data-tag-picker-submit>
                        <i class="fa-light fa-floppy-disk" aria-hidden="true"></i> Enregistrer
                    </button>
                </div>
            </form>
        @endif
    </div><!-- .card-body -->
</section><!-- .card -->
