{{--
    Tableau des éléments réseau du client connecté.

    Mêmes colonnes que l'écran AXN, sans les actions de modification et
    d'archivage : côté portail l'élément s'ouvre en consultation seule.

    Les caractéristiques (chiffrées en base, déchiffrées par le cast `encrypted`)
    ne s'affichent que si la bascule de la liste est active — reprise du
    `***************` du legacy.

    Variables attendues : `$elementsReseau`, `$search`, `$caracteristiquesVisibles`.
--}}
<div class="table-responsive">
    <table class="table table-hover bg-white border">
        <thead>
            <tr class="text-nowrap">
                <th scope="col">Libellé</th>
                <th scope="col">Caractéristiques</th>
                <th scope="col">Adresse IP</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($elementsReseau as $elementReseau)
                <tr>
                    <td>
                        <a href="{!! route('espace-client.elements-reseau.show', $elementReseau) !!}" class="fw-semibold">
                            {!! $elementReseau->libelle ? highlight_search($elementReseau->libelle, $search, 'libelle') : '<em>Sans libellé</em>' !!}
                        </a>
                    </td>
                    <td>
                        @if (!$elementReseau->caracteristiques)
                            —
                        @elseif ($caracteristiquesVisibles)
                            {{ $elementReseau->caracteristiques }}
                        @else
                            <span class="text-body-secondary font-monospace">***************</span>
                        @endif
                    </td>
                    <td>
                        @if ($elementReseau->adresse_ip)
                            <span class="font-monospace small">{!! highlight_search($elementReseau->adresse_ip, $search, 'adresse_ip') !!}</span>
                        @else
                            —
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-show
                                :url="route('espace-client.elements-reseau.show', $elementReseau)"
                                title="Consulter cet élément réseau" />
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
