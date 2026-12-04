{{--
    Sites couverts par le contrat, avec leur durée de déplacement propre
    (legacy `t90_17_site_cm.frais`, saisie en heures/minutes sur le même écran).

    Inclus dans la carte « Sites et envoi du suivi » du formulaire : un tableau,
    une ligne par site (case « couvert » + durée de déplacement). La durée d'un
    site décoché est grisée mais reste soumise.

    Ce bloc fait partie du formulaire principal du contrat : `sites_soumis`
    signale au contrôleur que l'association a bien été postée — sans ce marqueur,
    une soumission ne comportant pas ce bloc dissocierait tous les sites.
--}}
@if ($sitesClient->isEmpty())
    <div class="card-body">
        <p class="text-body-secondary mb-0">Aucun site actif chez ce client.</p>
    </div>
@else
    <input type="hidden" name="sites_soumis" value="1" />

    <div class="table-responsive">
        <table class="table contrat-sites align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col" style="width: 3rem;"><span class="visually-hidden">Couvert</span></th>
                    <th scope="col">Site couvert <span class="badge text-bg-secondary">{{ count($idsSites) }}</span></th>
                    <th scope="col">Déplacement</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sitesClient as $site)
                    @php($estCouvert = in_array($site->id, old('sites', $idsSites)))
                    <tr x-data="{ couvert: @js($estCouvert) }" x-bind:class="{ 'contrat-inactif': ! couvert }">
                        <td>
                            <input type="checkbox" name="sites[]" value="{{ $site->id }}"
                                id="site-{{ $site->id }}" class="form-check-input"
                                x-model="couvert" @checked($estCouvert) />
                        </td>
                        <td>
                            <label for="site-{{ $site->id }}" class="mb-0">
                                <span class="fw-medium">{{ $site->nom }}</span>
                                @if ($site->ville)
                                    <span class="text-body-secondary">· {{ $site->ville }}</span>
                                @endif
                            </label>
                        </td>
                        <td>
                            <x-duree-input name="durees_deplacement" :cle="$site->id" size="sm"
                                :label="'Déplacement vers '.$site->nom"
                                :minutes="$dureesDeplacement[$site->id] ?? 0" />
                            @if ($erreur = $errors->first('durees_deplacement.'.$site->id) ?: $errors->first('durees_deplacement_h.'.$site->id) ?: $errors->first('durees_deplacement_m.'.$site->id))
                                <div class="small text-danger-emphasis mt-1">{{ $erreur }}</div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div><!-- .table-responsive -->
@endif
