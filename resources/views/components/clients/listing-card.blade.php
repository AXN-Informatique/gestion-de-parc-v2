{{--
    Carte d'une liste client (domaines du client et leurs archives) : enveloppe le
    formulaire de recherche avancée et son tableau, puis le pied commun (par page,
    compteur réel « Affichage de X à Y sur Z » et pagination). Le pied n'apparaît
    que pour un paginator, comme dans les écrans liste déjà en place.
--}}
@props([
    'items',
    'action',
    'perPageSelect' => null,
    'perPage' => null,
])

<div class="card listing-card">
    {{ $slot }}

    @if ($items instanceof \Illuminate\Contracts\Pagination\Paginator)
        <div class="table-footer">
            <div class="listing-card__footer-start">
                @if ($perPageSelect && $items->total() > min($perPageSelect))
                    <x-search-helpers::per-page-select
                        :action="$action"
                        :options="$perPageSelect"
                        :current="$perPage" />
                @endif
                <span>Affichage de {{ $items->firstItem() ?? 0 }} à {{ $items->lastItem() ?? 0 }} sur {{ $items->total() }}</span>
            </div>
            <div>
                {!! $items->links() !!}
            </div>
        </div>
    @endif
</div>
