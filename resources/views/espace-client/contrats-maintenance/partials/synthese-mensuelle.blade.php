{{--
    Synthèse mensuelle du solde, en LECTURE SEULE.

    Ces lignes sont écrites par le service de calcul
    (App\Services\ContratsMaintenance\CalculSyntheseContratMaintenance), déclenché
    par AXN seulement : afficher cet écran ne recalcule et n'écrit rien —
    contrairement au legacy, où toute consultation réécrivait l'historique complet
    du contrat.

    Deux colonnes du legacy sont volontairement absentes, réservées au profil AXN
    (`if ($LogProfil == "ADM")`) : « Solde Actuel » et « Plaf. ». La première n'est
    de toute façon pas persistée côté Laravel.

    L'excédent facturé n'est pas rendu comme une saisie mais comme un texte
    calculé, et **uniquement** si le dépassement a été validé et que le temps
    facturé est non nul — reprise exacte de la condition legacy
    `if ($LogProfil != "ADM" && ($heure != "00" || $minute != "00") && $valid_excedent == "1")`.

    Chaque mois est un lien vers cette même fiche avec `?mois=AAAA-MM`, qui affiche
    le détail des interventions du mois : le legacy le chargeait en AJAX au clic
    sur la ligne, le portail n'ayant aucun JavaScript applicatif.

    Variables attendues : `$contratMaintenance`, `$historiquesSolde`,
    `$consommations`, `$moisSelectionne`.
--}}
<div class="card mt-4">
    <div class="card-header">
        <h2 class="card-title h5 mb-0"><i class="fa-light fa-chart-line"></i> Synthèse mensuelle</h2>
    </div>
    <div class="card-body">
        @if ($historiquesSolde->isEmpty())
            <p class="text-body-secondary mb-0">Aucun mois enregistré pour ce contrat.</p>
        @else
            <div class="table-responsive">
                <table class="table table-hover bg-white border mb-0">
                    <thead>
                        <tr class="text-nowrap">
                            <th scope="col">Mois</th>
                            <th scope="col">Solde début de mois</th>
                            <th scope="col">Consommation</th>
                            <th scope="col">Excédent facturé</th>
                            <th scope="col">À reporter</th>
                        </tr>
                    </thead>
                    <tbody class="align-middle">
                        @foreach ($historiquesSolde as $historique)
                            @php
                                $cleMois = $historique->mois?->format('Y-m');
                                $consommation = $cleMois !== null ? ($consommations[$cleMois] ?? 0) : 0;
                                $estSelectionne = $moisSelectionne !== null
                                    && $cleMois === $moisSelectionne->format('Y-m');
                            @endphp
                            <tr @class(['table-active' => $estSelectionne])>
                                <td class="text-nowrap">
                                    @if ($cleMois !== null)
                                        <a href="{!! route('espace-client.contrats-maintenance.show', [
                                            'contrat_maintenance' => $contratMaintenance,
                                            'mois' => $cleMois,
                                        ]) !!}">
                                            {{ $historique->mois->format('m/Y') }}
                                        </a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="text-nowrap">{{ duree_heures_minutes($historique->solde_debut_minutes) }}</td>
                                <td class="text-nowrap">{{ duree_heures_minutes($consommation) }}</td>
                                <td class="text-nowrap">
                                    @if ($historique->depassement_valide && $historique->excedent_facture_minutes > 0)
                                        {{ duree_heures_minutes($historique->excedent_facture_minutes) }}
                                    @endif
                                </td>
                                <td @class(['text-nowrap', 'text-danger' => $historique->a_reporter_minutes < 0])>
                                    {{ duree_heures_minutes($historique->a_reporter_minutes) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div><!-- .table-responsive -->
        @endif
    </div><!-- .card-body -->
</div><!-- .card -->
