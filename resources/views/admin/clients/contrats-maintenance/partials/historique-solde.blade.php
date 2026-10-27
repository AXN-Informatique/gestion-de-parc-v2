{{--
    Historique mensuel du solde, en LECTURE SEULE.

    Ces lignes sont écrites par le service de calcul de synthèse
    (App\Services\ContratsMaintenance\CalculSyntheseContratMaintenance), jamais
    par cet écran : contrairement au legacy, afficher un suivi ne déclenche
    aucun recalcul ni aucune écriture en base.

    Attend : $historiquesSolde (collection triée), et éventuellement $lienComplet.
--}}
<div class="card card-outline card-secondary mt-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="card-title h5 mb-0">
            <i class="fa-light fa-chart-line"></i> Suivi mensuel du solde
        </h2>
        @isset ($lienComplet)
            <a href="{!! $lienComplet !!}" class="btn btn-outline-secondary btn-sm">
                Voir tout l’historique
            </a>
        @endisset
    </div>
    <div class="card-body">
        @if ($historiquesSolde->isEmpty())
            <p class="text-body-secondary mb-0">
                Aucun mois enregistré pour ce contrat.
            </p>
        @else
            <div class="table-responsive">
                <table class="table table-sm table-hover bg-white border mb-0">
                    <thead>
                        <tr class="text-nowrap">
                            <th scope="col">Mois</th>
                            <th scope="col">Solde au début du mois</th>
                            <th scope="col">À reporter</th>
                            <th scope="col">Excédent facturé</th>
                            <th scope="col">Dépassement validé</th>
                            <th scope="col">Plafonné</th>
                            <th scope="col">Commentaire</th>
                        </tr>
                    </thead>
                    <tbody class="align-middle">
                        @foreach ($historiquesSolde as $historique)
                            <tr>
                                <td class="text-nowrap">{{ $historique->mois?->format('m/Y') }}</td>
                                <td class="text-nowrap">{{ duree_heures_minutes($historique->solde_debut_minutes) }}</td>
                                <td @class(['text-nowrap', 'text-danger' => $historique->a_reporter_minutes < 0])>
                                    {{ duree_heures_minutes($historique->a_reporter_minutes) }}
                                </td>
                                <td class="text-nowrap">{{ duree_heures_minutes($historique->excedent_facture_minutes) }}</td>
                                <td>
                                    @if ($historique->depassement_valide)
                                        <i class="fa-light fa-check text-success" title="Validé"></i>
                                    @else
                                        <i class="fa-light fa-xmark text-body-secondary" title="Non validé"></i>
                                    @endif
                                </td>
                                <td>
                                    @if ($historique->est_plafonne)
                                        <i class="fa-light fa-check text-success" title="Plafonné"></i>
                                    @else
                                        <i class="fa-light fa-xmark text-body-secondary" title="Non plafonné"></i>
                                    @endif
                                </td>
                                <td>{{ $historique->commentaire_depassement }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div><!-- .table-responsive -->
        @endif
    </div><!-- .card-body -->
</div><!-- .card -->
