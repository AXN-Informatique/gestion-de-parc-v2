{{--
    Tableau des éléments télécom du client connecté.

    Mêmes colonnes que l'écran AXN, sans les actions de modification et
    d'archivage : côté portail l'élément s'ouvre en consultation seule. Le modèle
    ne porte qu'un libellé — ni adresse IP, ni caractéristiques.

    Variables attendues : `$elementsTelecom`, `$search`.
--}}
<div class="table-responsive">
    <table class="table table-hover bg-white border">
        <thead>
            <tr class="text-nowrap">
                <th scope="col">Libellé</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($elementsTelecom as $elementTelecom)
                <tr>
                    <td>
                        <a href="{!! route('espace-client.elements-telecom.show', $elementTelecom) !!}" class="fw-semibold">
                            {!! $elementTelecom->libelle ? highlight_search($elementTelecom->libelle, $search, 'libelle') : '<em>Sans libellé</em>' !!}
                        </a>
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-show
                                :url="route('espace-client.elements-telecom.show', $elementTelecom)"
                                title="Consulter cet élément télécom" />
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
