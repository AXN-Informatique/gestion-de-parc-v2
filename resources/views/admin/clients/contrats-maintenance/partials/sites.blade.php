{{--
    Sites couverts par le contrat, avec leur durée de déplacement propre
    (legacy `t90_17_site_cm.frais`, saisie en heures/minutes sur le même écran).

    Même principe que l'association poste ↔ imprimante : une case à cocher par
    site, mais accompagnée ici d'un champ numérique plutôt que d'une seconde
    case, la donnée portée par le pivot étant une durée et non un indicateur.

    Ce bloc fait partie du formulaire principal du contrat : `sites_soumis`
    signale au contrôleur que l'association a bien été postée — sans ce marqueur,
    une soumission ne comportant pas ce bloc dissocierait tous les sites.
--}}
<div class="card card-outline card-primary mt-3">
    <div class="card-header">
        <h2 class="card-title h5 mb-0">
            <i class="fa-light fa-location-dot"></i> Sites couverts
            <span class="badge text-bg-secondary">{{ count($idsSites) }}</span>
        </h2>
    </div>
    <div class="card-body">
        @if ($sitesClient->isEmpty())
            <p class="text-body-secondary mb-0">Aucun site actif chez ce client.</p>
        @else
            <input type="hidden" name="sites_soumis" value="1" />

            <div class="row">
                @foreach ($sitesClient as $site)
                    <div class="col-md-6 mb-3">
                        <div class="form-check">
                            <input type="checkbox" name="sites[]" value="{{ $site->id }}"
                                id="site-{{ $site->id }}" class="form-check-input"
                                @checked(in_array($site->id, old('sites', $idsSites)))/>
                            <label for="site-{{ $site->id }}" class="form-check-label">
                                {{ $site->nom }}
                                @if ($site->ville)
                                    <span class="text-body-secondary">— {{ $site->ville }}</span>
                                @endif
                            </label>
                        </div>
                        <div class="input-group input-group-sm ms-4 mt-1" style="max-width: 16rem;">
                            <span class="input-group-text">Déplacement</span>
                            <input type="number" name="durees_deplacement[{{ $site->id }}]"
                                id="site-{{ $site->id }}-duree" min="0" step="1"
                                value="{{ old('durees_deplacement.'.$site->id, $dureesDeplacement[$site->id] ?? 0) }}"
                                class="form-control" />
                            <span class="input-group-text">min</span>
                        </div>
                    </div><!-- .col-* -->
                @endforeach
            </div><!-- .row -->
        @endif
    </div><!-- .card-body -->
</div><!-- .card -->
