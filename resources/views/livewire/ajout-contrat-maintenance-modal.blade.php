{{--
    Modale « Ajouter un contrat de maintenance »
    (App\Livewire\AjoutContratMaintenanceModal), ouverte par l'événement
    `ouvrir-ajout-contrat`. Coquille commune : components/modale-livewire.
    Champs, libellés et règles en phrases à trous de l'écran de modification
    (admin/clients/contrats-maintenance/partials/form.blade.php), regroupés en
    sections titrées plutôt qu'en cartes, une carte dans une modale doublant
    l'encadrement. Sans sites ni suivi du solde : ils se gèrent sur la fiche du
    contrat, ouverte après l'ajout.

    Les champs qu'une case rend sans effet (plafond, prix hors forfait) sont
    grisés, jamais désactivés, comme sur la fiche.
--}}
@php
    $classe = fn (string $nom, string $base = 'form-control'): string => $base.($errors->has($nom) ? ' is-invalid' : '');

    /** Premier message d'erreur d'une durée : champ en minutes, ou sa partie heures / minutes. */
    $erreurDuree = fn (string $champ): ?string => $errors->first($champ)
        ?: $errors->first($champ.'_h')
        ?: $errors->first($champ.'_m')
        ?: null;
@endphp
<x-modale-livewire id="ajout-contrat" evenement="ouvrir-ajout-contrat" icone="file-contract" taille="modal-xl"
    action="enregistrer" titre="Ajouter un contrat de maintenance" libelle-bouton="Créer le contrat">

    <p class="text-body-secondary small mb-3">
        {{ $client->raison_sociale }} · les sites couverts et leur durée de déplacement se rattachent
        ensuite depuis la fiche du contrat.
    </p>

    <h3 class="h6 text-body-secondary mb-3">Contrat</h3>

    <div class="row g-3 mb-3">
        <div class="col-sm-3">
            <label for="ajout-contrat-numero" class="form-label">N° de contrat <x-required-field-marker /></label>
            <input type="text" id="ajout-contrat-numero" maxlength="20" required
                wire:model="champs.numero_contrat" class="{{ $classe('numero_contrat') }}" />
            @error('numero_contrat')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="col-sm-9 col-lg-5">
            <label for="ajout-contrat-intitule" class="form-label">Intitulé</label>
            <input type="text" id="ajout-contrat-intitule" maxlength="100"
                wire:model="champs.intitule" class="{{ $classe('intitule') }}" />
            @error('intitule')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="col-sm-6 col-lg-2">
            <label for="ajout-contrat-type" class="form-label">Type <x-required-field-marker /></label>
            <x-liste-livewire model="champs.type_id" id="ajout-contrat-type" required>
                <option value="">—</option>
                @foreach ($types as $typeId => $typeLibelle)
                    <option value="{{ $typeId }}">{{ $typeLibelle }}</option>
                @endforeach
            </x-liste-livewire>
            @error('type_id')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="col-sm-6 col-lg-2">
            <label for="ajout-contrat-etat" class="form-label">État <x-required-field-marker /></label>
            <x-liste-livewire model="champs.etat_id" id="ajout-contrat-etat" required>
                <option value="">—</option>
                @foreach ($etats as $etatId => $etatLibelle)
                    <option value="{{ $etatId }}">{{ $etatLibelle }}</option>
                @endforeach
            </x-liste-livewire>
            @error('etat_id')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-sm-4">
            <label for="ajout-contrat-date-debut" class="form-label">Du <x-required-field-marker /></label>
            <input type="date" id="ajout-contrat-date-debut" required
                wire:model="champs.date_debut" class="{{ $classe('date_debut') }}" />
            @error('date_debut')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="col-sm-4">
            <label for="ajout-contrat-date-fin" class="form-label">Au <x-required-field-marker /></label>
            <input type="date" id="ajout-contrat-date-fin" required aria-describedby="ajout-contrat-date-fin-aide"
                wire:model="champs.date_fin" class="{{ $classe('date_fin') }}" />
            @error('date_fin')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text" id="ajout-contrat-date-fin-aide">Non recalculée à partir de la durée.</div>
        </div>
        <div class="col-sm-4">
            <label for="ajout-contrat-duree" class="form-label">Durée <x-required-field-marker /></label>
            <div @class(['input-group', 'has-validation' => $errors->has('duree_mois')])>
                <input type="number" id="ajout-contrat-duree" min="0" step="1" required
                    wire:model="champs.duree_mois" class="{{ $classe('duree_mois', 'form-control text-end') }}" />
                <span class="input-group-text">mois</span>
                @error('duree_mois')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="col-md-6">
            <label for="ajout-contrat-commentaire-contractuel" class="form-label">
                Commentaire contractuel <span class="text-body-secondary fw-normal small">· visible par le client</span>
            </label>
            <input type="text" id="ajout-contrat-commentaire-contractuel" maxlength="100"
                wire:model="champs.commentaire_contractuel" class="{{ $classe('commentaire_contractuel') }}" />
            @error('commentaire_contractuel')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="col-md-6">
            <label for="ajout-contrat-commentaire-interne" class="form-label">
                Commentaire interne <span class="text-body-secondary fw-normal small">· jamais affiché au client</span>
            </label>
            <input type="text" id="ajout-contrat-commentaire-interne" maxlength="100"
                wire:model="champs.commentaire_interne" class="{{ $classe('commentaire_interne') }}" />
            @error('commentaire_interne')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div><!-- .row -->

    <h3 class="h6 text-body-secondary mt-4 mb-3">Forfait, solde et facturation</h3>

    <div class="contrat-regles mb-3">

        <div class="contrat-regle">
            <span class="contrat-regle__icone" aria-hidden="true"><i class="fa-light fa-clock"></i></span>
            <div class="contrat-regle__texte">
                <label for="ajout-contrat-forfait-h" class="mb-0">Chaque mois, le client dispose de</label>
                <x-duree-input name="duree_forfait_minutes" id="ajout-contrat-forfait-h" label="Temps vendu par mois"
                    modele="champs.duree_forfait_minutes" />
                <label for="ajout-contrat-prix-forfait" class="mb-0">pour</label>
                <span class="input-group">
                    <input type="number" id="ajout-contrat-prix-forfait" min="0" step="0.01"
                        wire:model="champs.prix_forfait" class="{{ $classe('prix_forfait') }}" />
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
                <label for="ajout-contrat-periodicite" class="mb-0">Facturation</label>
                <x-liste-livewire model="champs.periodicite_id" id="ajout-contrat-periodicite" class="contrat-regle__select">
                    <option value="">—</option>
                    @foreach ($periodicites as $periodiciteId => $periodiciteLibelle)
                        <option value="{{ $periodiciteId }}">{{ $periodiciteLibelle }}</option>
                    @endforeach
                </x-liste-livewire>
                <label for="ajout-contrat-paiement" class="mb-0">par</label>
                <x-liste-livewire model="champs.paiement_id" id="ajout-contrat-paiement" class="contrat-regle__select">
                    <option value="">—</option>
                    @foreach ($paiements as $paiementId => $paiementLibelle)
                        <option value="{{ $paiementId }}">{{ $paiementLibelle }}</option>
                    @endforeach
                </x-liste-livewire>
                <label for="ajout-contrat-prix-unitaire" class="mb-0 text-body-secondary">· prix unitaire</label>
                <span class="input-group">
                    <input type="number" id="ajout-contrat-prix-unitaire" min="0" step="0.01"
                        wire:model="champs.prix_unitaire_ht" class="{{ $classe('prix_unitaire_ht') }}" />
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
                    <input type="checkbox" id="ajout-contrat-plafonne" class="form-check-input"
                        wire:model.live="champs.est_plafonne" />
                    <label for="ajout-contrat-plafonne" class="form-check-label">dans la limite de</label>
                </div>
                <x-duree-input name="plafond_minutes" id="ajout-contrat-plafond-h" label="Plafond de report"
                    modele="champs.plafond_minutes" :class="$champs['est_plafonne'] ? '' : 'contrat-inactif'" />
            </div>
            <div class="contrat-regle__aide">
                @if ($champs['est_plafonne'])
                    Au-delà du plafond, le temps restant n’est pas reporté.
                @else
                    Plafond désactivé : tout le temps restant est reporté, sans limite.
                @endif
            </div>
            @if ($erreur = $erreurDuree('plafond_minutes'))
                <div class="contrat-regle__erreur">{{ $erreur }}</div>
            @endif
        </div>

        <div class="contrat-regle">
            <span class="contrat-regle__icone" aria-hidden="true"><i class="fa-light fa-triangle-exclamation"></i></span>
            <div class="contrat-regle__texte">
                <label for="ajout-contrat-depassement-h" class="mb-0">Il peut dépasser son forfait de</label>
                <x-duree-input name="depassement_autorise_minutes" id="ajout-contrat-depassement-h" label="Dépassement autorisé"
                    modele="champs.depassement_autorise_minutes" />
                <div class="form-check form-switch">
                    <input type="checkbox" id="ajout-contrat-facturable" class="form-check-input"
                        wire:model.live="champs.depassement_facturable" />
                    <label for="ajout-contrat-facturable" class="form-check-label">facturé</label>
                </div>
                <span @class(['input-group', 'contrat-inactif' => ! $champs['depassement_facturable']])>
                    <input type="number" id="ajout-contrat-prix-hors-forfait" min="0" step="0.01"
                        aria-label="Prix horaire hors forfait"
                        wire:model.blur="champs.prix_heure_hors_forfait" class="{{ $classe('prix_heure_hors_forfait') }}" />
                    <span class="input-group-text">€ HT / h</span>
                </span>
            </div>
            <div class="contrat-regle__aide">
                Usage AXN : deux fois le forfait mensuel.
                @if ($champs['depassement_facturable'] && ! ((float) $champs['prix_heure_hors_forfait'] > 0))
                    <span class="text-warning-emphasis">
                        <i class="fa-light fa-triangle-exclamation" aria-hidden="true"></i>
                        Prix horaire à 0 : le dépassement est facturé 0 €.
                    </span>
                @endif
            </div>
            @if ($erreur = $erreurDuree('depassement_autorise_minutes') ?? $errors->first('prix_heure_hors_forfait'))
                <div class="contrat-regle__erreur">{{ $erreur }}</div>
            @endif
        </div>

        <div class="contrat-regle">
            <span class="contrat-regle__icone" aria-hidden="true"><i class="fa-light fa-flag"></i></span>
            <div class="contrat-regle__texte">
                <label for="ajout-contrat-solde-h" class="mb-0">Le suivi démarre avec un solde de</label>
                <x-duree-input name="solde_initial_minutes" id="ajout-contrat-solde-h" label="Solde initial" negatif
                    modele="champs.solde_initial_minutes" />
            </div>
            <div class="contrat-regle__aide">
                Négatif pour reprendre une dette d’heures (ex. « -2 » h 30).
            </div>
            @if ($erreur = $erreurDuree('solde_initial_minutes'))
                <div class="contrat-regle__erreur">{{ $erreur }}</div>
            @endif
        </div>

        <div class="contrat-regle">
            <span class="contrat-regle__icone" aria-hidden="true"><i class="fa-light fa-headset"></i></span>
            <div class="contrat-regle__texte">
                <div class="form-check form-switch">
                    <input type="checkbox" id="ajout-contrat-telemaintenance" class="form-check-input"
                        wire:model="champs.acces_telemaintenance" />
                    <label for="ajout-contrat-telemaintenance" class="form-check-label">Inclut la télémaintenance</label>
                </div>
            </div>
        </div>

    </div><!-- .contrat-regles -->

    <h3 class="h6 text-body-secondary mt-4 mb-3">Envoi du suivi</h3>

    <div class="row g-3">
        <div class="col-md-4">
            <label for="ajout-contrat-mode-envoi" class="form-label">Envoi du suivi</label>
            <x-liste-livewire model="champs.mode_envoi" id="ajout-contrat-mode-envoi">
                <option value="">— Aucun envoi</option>
                @foreach ($modesEnvoi as $modeValeur => $modeLibelle)
                    <option value="{{ $modeValeur }}">{{ $modeLibelle }}</option>
                @endforeach
            </x-liste-livewire>
            @error('mode_envoi')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="col-md-8">
            <label for="ajout-contrat-email" class="form-label">E-mail du destinataire</label>
            <input type="text" id="ajout-contrat-email" maxlength="100" aria-describedby="ajout-contrat-email-aide"
                wire:model="champs.email_envoi_compte_rendu" class="{{ $classe('email_envoi_compte_rendu') }}" />
            @error('email_envoi_compte_rendu')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text" id="ajout-contrat-email-aide">Plusieurs adresses : séparez-les par des virgules.</div>
        </div>
    </div><!-- .row -->
</x-modale-livewire>
