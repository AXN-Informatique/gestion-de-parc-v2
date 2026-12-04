{{--
    Formulaire de modification du contrat de maintenance (l'ajout passe par la
    modale livewire/ajout-contrat-maintenance-modal, mêmes champs).

    Deux colonnes. À gauche le paramétrage, dont les règles du forfait
    rédigées en phrases à trous ; à droite, collé sous la barre du haut, le
    suivi du solde (lecture seule).

    Durées saisies en heures + minutes (<x-duree-input>), recomposées en
    minutes par ContratMaintenanceRequest.

    Les champs qu'une case rend sans effet (plafond, prix hors forfait, durée de
    déplacement d'un site décoché) sont grisés, jamais désactivés : un champ
    désactivé n'est pas soumis, et sa valeur serait remise à 0.
--}}
@php
    $estPlafonne = (bool) old('est_plafonne', $contratMaintenance->est_plafonne);
    $depassementFacturable = (bool) old('depassement_facturable', $contratMaintenance->depassement_facturable);
    $prixHeureHorsForfait = old('prix_heure_hors_forfait', $contratMaintenance->prix_heure_hors_forfait);

    /** Premier message d'erreur d'une durée : champ en minutes, ou sa partie heures / minutes. */
    $erreurDuree = fn (string $champ): ?string => $errors->first($champ)
        ?: $errors->first($champ.'_h')
        ?: $errors->first($champ.'_m')
        ?: null;
@endphp

<div class="row g-4">
<div class="col-xl-7 col-xxl-8"
    x-data="{ modifie: false }" x-on:input="modifie = true" x-on:change="modifie = true">

{{-- Contrat ================================================================ --}}
<section class="card mb-3" aria-labelledby="titre-contrat">
    <div class="card-header">
        <h2 class="card-title h5 mb-0" id="titre-contrat">
            <i class="fa-light fa-file-contract" aria-hidden="true"></i> Contrat
        </h2>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-sm-3 col-xxl-2">
                <label for="numero_contrat" class="form-label">N° de contrat <x-required-field-marker /></label>
                <input type="text" name="numero_contrat" id="numero_contrat" maxlength="20"
                    value="{{ old('numero_contrat', $contratMaintenance->numero_contrat) }}"
                    class="form-control" required />
            </div>
            <div class="col-sm-9 col-xxl-5">
                <label for="intitule" class="form-label">Intitulé</label>
                <input type="text" name="intitule" id="intitule" maxlength="100"
                    value="{{ old('intitule', $contratMaintenance->intitule) }}" class="form-control" />
            </div>
            <div class="col-sm-6 col-xxl-3">
                <label for="type_id" class="form-label">Type <x-required-field-marker /></label>
                <select name="type_id" id="type_id" class="form-select" required>
                    <option value="">—</option>
                    @foreach ($types as $typeId => $typeLibelle)
                        <option value="{{ $typeId }}" @selected(old('type_id', $contratMaintenance->type_id) == $typeId)>{{ $typeLibelle }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-xxl-2">
                <label for="etat_id" class="form-label">État <x-required-field-marker /></label>
                <select name="etat_id" id="etat_id" class="form-select" required>
                    <option value="">—</option>
                    @foreach ($etats as $etatId => $etatLibelle)
                        <option value="{{ $etatId }}" @selected(old('etat_id', $contratMaintenance->etat_id) == $etatId)>{{ $etatLibelle }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-sm-4">
                <label for="date_debut" class="form-label">Du <x-required-field-marker /></label>
                <input type="date" name="date_debut" id="date_debut"
                    value="{{ old('date_debut', $contratMaintenance->date_debut?->format('Y-m-d')) }}"
                    class="form-control" required />
            </div>
            <div class="col-sm-4">
                <label for="date_fin" class="form-label">Au <x-required-field-marker /></label>
                <input type="date" name="date_fin" id="date_fin"
                    value="{{ old('date_fin', $contratMaintenance->date_fin?->format('Y-m-d')) }}"
                    class="form-control" required aria-describedby="date_fin-aide" />
                <div class="form-text" id="date_fin-aide">Non recalculée à partir de la durée.</div>
            </div>
            <div class="col-sm-4">
                <label for="duree_mois" class="form-label">Durée <x-required-field-marker /></label>
                <div class="input-group">
                    <input type="number" name="duree_mois" id="duree_mois" min="0" step="1"
                        value="{{ old('duree_mois', $contratMaintenance->duree_mois) }}"
                        class="form-control text-end" required />
                    <span class="input-group-text">mois</span>
                </div>
            </div>

            <div class="col-md-6">
                <label for="commentaire_contractuel" class="form-label">
                    Commentaire contractuel <span class="text-body-secondary fw-normal small">· visible par le client</span>
                </label>
                <input type="text" name="commentaire_contractuel" id="commentaire_contractuel" maxlength="100"
                    value="{{ old('commentaire_contractuel', $contratMaintenance->commentaire_contractuel) }}"
                    class="form-control" />
            </div>
            <div class="col-md-6">
                <label for="commentaire_interne" class="form-label">
                    Commentaire interne <span class="text-body-secondary fw-normal small">· jamais affiché au client</span>
                </label>
                <input type="text" name="commentaire_interne" id="commentaire_interne" maxlength="100"
                    value="{{ old('commentaire_interne', $contratMaintenance->commentaire_interne) }}"
                    class="form-control" />
            </div>
        </div><!-- .row -->
    </div><!-- .card-body -->
</section>

{{-- Forfait, solde et facturation : une règle par phrase ===================== --}}
<section class="card mb-3" aria-labelledby="titre-regles"
    x-data="{
        plafonne: @js($estPlafonne),
        facturable: @js($depassementFacturable),
        prixHorsForfait: @js((string) $prixHeureHorsForfait),
    }">
    <div class="card-header">
        <h2 class="card-title h5 mb-0" id="titre-regles">
            <i class="fa-light fa-scale-balanced" aria-hidden="true"></i> Forfait, solde et facturation
        </h2>
    </div>
    <div class="card-body">
        <div class="contrat-regles">

            <div class="contrat-regle">
                <span class="contrat-regle__icone" aria-hidden="true"><i class="fa-light fa-clock"></i></span>
                <div class="contrat-regle__texte">
                    <label for="duree_forfait_minutes-h" class="mb-0">Chaque mois, le client dispose de</label>
                    <x-duree-input name="duree_forfait_minutes" label="Temps vendu par mois"
                        :minutes="$contratMaintenance->duree_forfait_minutes ?? 0" />
                    <label for="prix_forfait" class="mb-0">pour</label>
                    <span class="input-group">
                        <input type="number" name="prix_forfait" id="prix_forfait" min="0" step="0.01"
                            value="{{ old('prix_forfait', $contratMaintenance->prix_forfait) }}"
                            @class(['form-control', 'is-invalid' => $errors->has('prix_forfait')]) />
                        <span class="input-group-text">€ HT</span>
                    </span>
                </div>
                @if ($erreur = $erreurDuree('duree_forfait_minutes') ?? $errors->first('prix_forfait'))
                    <div class="contrat-regle__erreur">{{ $erreur }}</div>
                @endif
            </div>

            <div class="contrat-regle">
                <span class="contrat-regle__icone" aria-hidden="true"><i class="fa-light fa-file-invoice"></i></span>
                <div class="contrat-regle__texte">
                    <label for="periodicite_id" class="mb-0">Facturation</label>
                    <select name="periodicite_id" id="periodicite_id" class="form-select contrat-regle__select">
                        <option value="">—</option>
                        @foreach ($periodicites as $periodiciteId => $periodiciteLibelle)
                            <option value="{{ $periodiciteId }}" @selected(old('periodicite_id', $contratMaintenance->periodicite_id) == $periodiciteId)>{{ $periodiciteLibelle }}</option>
                        @endforeach
                    </select>
                    <label for="paiement_id" class="mb-0">par</label>
                    <select name="paiement_id" id="paiement_id" class="form-select contrat-regle__select">
                        <option value="">—</option>
                        @foreach ($paiements as $paiementId => $paiementLibelle)
                            <option value="{{ $paiementId }}" @selected(old('paiement_id', $contratMaintenance->paiement_id) == $paiementId)>{{ $paiementLibelle }}</option>
                        @endforeach
                    </select>
                    <label for="prix_unitaire_ht" class="mb-0 text-body-secondary">· prix unitaire</label>
                    <span class="input-group">
                        <input type="number" name="prix_unitaire_ht" id="prix_unitaire_ht" min="0" step="0.01"
                            value="{{ old('prix_unitaire_ht', $contratMaintenance->prix_unitaire_ht) }}"
                            @class(['form-control', 'is-invalid' => $errors->has('prix_unitaire_ht')]) />
                        <span class="input-group-text">€ HT</span>
                    </span>
                </div>
                @if ($erreur = $errors->first('periodicite_id') ?: $errors->first('paiement_id') ?: $errors->first('prix_unitaire_ht'))
                    <div class="contrat-regle__erreur">{{ $erreur }}</div>
                @endif
            </div>

            <div class="contrat-regle">
                <span class="contrat-regle__icone" aria-hidden="true"><i class="fa-light fa-arrows-rotate"></i></span>
                <div class="contrat-regle__texte">
                    Le temps non consommé est reporté au mois suivant,
                    <div class="form-check form-switch">
                        <input type="checkbox" name="est_plafonne" id="est_plafonne" value="1" class="form-check-input"
                            x-model="plafonne" @checked($estPlafonne) />
                        <label for="est_plafonne" class="form-check-label">dans la limite de</label>
                    </div>
                    <x-duree-input name="plafond_minutes" label="Plafond de report"
                        :minutes="$contratMaintenance->plafond_minutes ?? 0"
                        x-bind:class="{ 'contrat-inactif': ! plafonne }" />
                </div>
                <div class="contrat-regle__aide" x-show="! plafonne" @style(['display: none' => $estPlafonne])>
                    Plafond désactivé : tout le temps restant est reporté, sans limite.
                </div>
                <div class="contrat-regle__aide" x-show="plafonne" @style(['display: none' => ! $estPlafonne])>
                    Au-delà du plafond, le temps restant n’est pas reporté.
                </div>
                @if ($erreur = $erreurDuree('plafond_minutes'))
                    <div class="contrat-regle__erreur">{{ $erreur }}</div>
                @endif
            </div>

            <div class="contrat-regle">
                <span class="contrat-regle__icone" aria-hidden="true"><i class="fa-light fa-triangle-exclamation"></i></span>
                <div class="contrat-regle__texte">
                    <label for="depassement_autorise_minutes-h" class="mb-0">Il peut dépasser son forfait de</label>
                    <x-duree-input name="depassement_autorise_minutes" label="Dépassement autorisé"
                        :minutes="$contratMaintenance->depassement_autorise_minutes ?? 0" />
                    <div class="form-check form-switch">
                        <input type="checkbox" name="depassement_facturable" id="depassement_facturable" value="1"
                            class="form-check-input" x-model="facturable" @checked($depassementFacturable) />
                        <label for="depassement_facturable" class="form-check-label">facturé</label>
                    </div>
                    <span class="input-group" x-bind:class="{ 'contrat-inactif': ! facturable }">
                        <input type="number" name="prix_heure_hors_forfait" id="prix_heure_hors_forfait" min="0" step="0.01"
                            value="{{ $prixHeureHorsForfait }}" x-model="prixHorsForfait"
                            aria-label="Prix horaire hors forfait"
                            @class(['form-control', 'is-invalid' => $errors->has('prix_heure_hors_forfait')]) />
                        <span class="input-group-text">€ HT / h</span>
                    </span>
                </div>
                <div class="contrat-regle__aide">
                    Usage AXN : deux fois le forfait mensuel.
                    <span class="text-warning-emphasis" x-show="facturable && ! (parseFloat(prixHorsForfait) > 0)"
                        @style(['display: none' => ! ($depassementFacturable && ! ((float) $prixHeureHorsForfait > 0))])>
                        <i class="fa-light fa-triangle-exclamation" aria-hidden="true"></i>
                        Prix horaire à 0 : le dépassement est facturé 0 €.
                    </span>
                </div>
                @if ($erreur = $erreurDuree('depassement_autorise_minutes') ?? $errors->first('prix_heure_hors_forfait'))
                    <div class="contrat-regle__erreur">{{ $erreur }}</div>
                @endif
            </div>

            <div class="contrat-regle">
                <span class="contrat-regle__icone" aria-hidden="true"><i class="fa-light fa-flag"></i></span>
                <div class="contrat-regle__texte">
                    <label for="solde_initial_minutes-h" class="mb-0">Le suivi démarre avec un solde de</label>
                    <x-duree-input name="solde_initial_minutes" label="Solde initial" negatif
                        :minutes="$contratMaintenance->solde_initial_minutes ?? 0" />
                </div>
                <div class="contrat-regle__aide">
                    Négatif pour reprendre une dette d’heures (ex. « -2 » h 30).
                    Un mois déjà enregistré n’est plus recalculé : ces valeurs ne changent que les mois suivants.
                </div>
                @if ($erreur = $erreurDuree('solde_initial_minutes'))
                    <div class="contrat-regle__erreur">{{ $erreur }}</div>
                @endif
            </div>

            <div class="contrat-regle">
                <span class="contrat-regle__icone" aria-hidden="true"><i class="fa-light fa-headset"></i></span>
                <div class="contrat-regle__texte">
                    <div class="form-check form-switch">
                        <input type="checkbox" name="acces_telemaintenance" id="acces_telemaintenance" value="1"
                            class="form-check-input"
                            @checked(old('acces_telemaintenance', $contratMaintenance->acces_telemaintenance)) />
                        <label for="acces_telemaintenance" class="form-check-label">Inclut la télémaintenance</label>
                    </div>
                </div>
            </div>

        </div><!-- .contrat-regles -->
    </div><!-- .card-body -->
</section>

{{-- Sites couverts et envoi du suivi ======================================== --}}
<section class="card mb-3" aria-labelledby="titre-couverture">
    <div class="card-header">
        <h2 class="card-title h5 mb-0" id="titre-couverture">
            <i class="fa-light fa-location-dot" aria-hidden="true"></i> Sites et envoi du suivi
        </h2>
    </div>

    @include('admin.clients.contrats-maintenance.partials.sites')

    <div class="card-body border-top">
        <div class="row g-3">
            <div class="col-md-4">
                <label for="mode_envoi" class="form-label">Envoi du suivi</label>
                <select name="mode_envoi" id="mode_envoi" class="form-select">
                    <option value="">— Aucun envoi</option>
                    @foreach ($modesEnvoi as $modeValeur => $modeLibelle)
                        <option value="{{ $modeValeur }}" @selected(old('mode_envoi', $contratMaintenance->mode_envoi?->value) == $modeValeur)>{{ $modeLibelle }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-8">
                <label for="email_envoi_compte_rendu" class="form-label">E-mail du destinataire</label>
                <input type="text" name="email_envoi_compte_rendu" id="email_envoi_compte_rendu" maxlength="100"
                    value="{{ old('email_envoi_compte_rendu', $contratMaintenance->email_envoi_compte_rendu) }}"
                    class="form-control" aria-describedby="email_envoi_compte_rendu-aide" />
                <div class="form-text" id="email_envoi_compte_rendu-aide">Plusieurs adresses : séparez-les par des virgules.</div>
            </div>
        </div>
    </div>
</section>

<div class="form-savebar">
    <div class="btn-group" role="group">
        <x-btn-save />
        <x-btn-back-list :url="route('admin.clients.contrats-maintenance.list', array_merge(['client' => $client], session('clients-contrats-maintenance-qs', [])))" />
    </div>
    <div class="small text-body-secondary" aria-live="polite">
        <span x-show="modifie" style="display: none;" class="text-warning-emphasis fw-medium">
            <i class="fa-light fa-circle-exclamation" aria-hidden="true"></i> Modifications non enregistrées
        </span>
        <span x-show="! modifie">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></span>
    </div>
</div>

</div><!-- colonne paramétrage -->

<div class="col-xl-5 col-xxl-4">
    <div class="sticky-identity">
        @include('admin.clients.contrats-maintenance.partials.suivi-solde')
    </div>
</div>
</div><!-- .row -->
