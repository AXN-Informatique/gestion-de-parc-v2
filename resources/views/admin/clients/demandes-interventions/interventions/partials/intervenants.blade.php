{{-- Temps passé par intervenant (legacy `t97_intervenant_tache`, bloc
     « intervenants » de `clt_tache.php`). Saisie rouverte le 2026-09-23 avec
     l'import du personnel AXN dans `users` (`intervenants:import`). --}}
<div class="card card-outline card-primary mt-3">
    <div class="card-header">
        <h2 class="card-title h5 mb-0">
            <i class="fa-light fa-user-clock"></i> Temps passé
            <span class="badge text-bg-secondary">{{ $intervenants->count() }}</span>
        </h2>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover bg-white border">
                <thead>
                    <tr class="text-nowrap">
                        <th scope="col">Intervenant</th>
                        <th scope="col">Bureau (min)</th>
                        <th scope="col">Sur site (min)</th>
                        <th scope="col">Sous-total</th>
                        <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="align-middle">
                    @forelse ($intervenants as $ligne)
                        {{-- Le formulaire de mise à jour ne peut pas envelopper les <td> ci-dessous :
                             un <form> n'est pas un contenu de table valide entre <tr> et <td>, et les
                             navigateurs en sortent les champs (« foster parenting »), les détachant
                             silencieusement du formulaire — vérifié empiriquement, le bouton
                             « Enregistrer » ne soumettait alors plus rien. Les champs restent dans
                             leur <td>, rattachés par l'attribut `form` à un <form> déclaré hors table
                             (cf. plus bas). --}}
                        <tr>
                            <td>
                                @if ($ligne->intervenant)
                                    {{ $ligne->intervenant->name }}
                                @else
                                    <span class="text-body-secondary" title="Ligne reprise du legacy, personnel non identifié">
                                        Intervenant inconnu
                                    </span>
                                @endif
                            </td>
                            <td>
                                <input type="number" name="duree_bureau_minutes" value="{{ $ligne->duree_bureau_minutes }}"
                                    form="form-maj-intervenant-{{ $ligne->id }}"
                                    class="form-control form-control-sm" style="width: 6rem;" />
                            </td>
                            <td>
                                <input type="number" name="duree_site_minutes" value="{{ $ligne->duree_site_minutes }}"
                                    form="form-maj-intervenant-{{ $ligne->id }}"
                                    class="form-control form-control-sm" style="width: 6rem;" />
                            </td>
                            <td class="text-nowrap">{{ duree_heures_minutes($ligne->dureeMinutes()) }}</td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <button type="submit" form="form-maj-intervenant-{{ $ligne->id }}"
                                        class="btn btn-outline-secondary" title="Enregistrer">
                                        <i class="fa-light fa-check"></i>
                                    </button>
                                </div>
                            </td>
                            <td class="text-end" style="width: 0;">
                                <form action="{{ route('admin.clients.demandes-interventions.interventions.intervenants.destroy', [$client, $demande, $intervention, $ligne]) }}"
                                    method="POST" onsubmit="return confirm('Retirer ce temps d’intervenant ?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Retirer">
                                        <i class="fa-light fa-xmark"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-body-secondary">
                                Aucun temps saisi pour ce compte-rendu.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <th scope="row" colspan="3" class="text-end">Temps de trajet</th>
                        <td colspan="2" class="text-nowrap">{{ duree_heures_minutes($intervention->duree_trajet_minutes) }}</td>
                    </tr>
                    <tr class="fw-semibold">
                        <th scope="row" colspan="3" class="text-end">Temps total de l’intervention</th>
                        <td colspan="2" class="text-nowrap">{{ duree_heures_minutes($intervention->dureeTotaleMinutes()) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div><!-- .table-responsive -->

        {{-- Formulaires de mise à jour, un par ligne : déclarés hors table pour rester valides
             (cf. commentaire ci-dessus), les champs de chaque ligne s'y rattachent par `form=""`. --}}
        @foreach ($intervenants as $ligne)
            <form id="form-maj-intervenant-{{ $ligne->id }}"
                action="{{ route('admin.clients.demandes-interventions.interventions.intervenants.update', [$client, $demande, $intervention, $ligne]) }}"
                method="POST" class="d-none" aria-hidden="true">
                @csrf
                @method('PUT')
            </form>
        @endforeach

        <form action="{{ route('admin.clients.demandes-interventions.interventions.intervenants.store', [$client, $demande, $intervention]) }}"
            method="POST" class="row g-2 align-items-end mt-2">
            @csrf
            <div class="col-md-5">
                <label for="intervenant_id" class="form-label">Ajouter un intervenant</label>
                <select name="intervenant_id" id="intervenant_id" class="form-select" required>
                    <option value="">—</option>
                    @foreach ($techniciens as $technicienId => $technicienNom)
                        <option value="{{ $technicienId }}">{{ $technicienNom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="duree_bureau_minutes_ajout" class="form-label">Bureau (min)</label>
                <input type="number" name="duree_bureau_minutes" id="duree_bureau_minutes_ajout"
                    class="form-control" value="0" />
            </div>
            <div class="col-md-3">
                <label for="duree_site_minutes_ajout" class="form-label">Sur site (min)</label>
                <input type="number" name="duree_site_minutes" id="duree_site_minutes_ajout"
                    class="form-control" value="0" />
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-outline-primary w-100" title="Ajouter">
                    <i class="fa-light fa-plus"></i>
                </button>
            </div>
        </form>
    </div><!-- .card-body -->
</div><!-- .card -->
