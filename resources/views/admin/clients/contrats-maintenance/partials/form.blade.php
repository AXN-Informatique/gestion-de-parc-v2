<div class="card card-outline card-primary">
    <div class="card-header">
        <h2 class="card-title h5 mb-0">Identification du contrat</h2>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="numero_contrat" class="form-label">N° de contrat <x-required-field-marker /></label>
                    <input type="text" name="numero_contrat" id="numero_contrat" maxlength="20"
                        value="{{ old('numero_contrat', $contratMaintenance->numero_contrat) }}"
                        class="form-control" required />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-5">
                <div class="mb-3">
                    <label for="intitule" class="form-label">Intitulé</label>
                    <input type="text" name="intitule" id="intitule" maxlength="100"
                        value="{{ old('intitule', $contratMaintenance->intitule) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="type_id" class="form-label">Type de contrat <x-required-field-marker /></label>
                    <select name="type_id" id="type_id" class="form-select" required>
                        <option value="">—</option>
                        @foreach ($types as $typeId => $typeLibelle)
                            <option value="{{ $typeId }}" @selected(old('type_id', $contratMaintenance->type_id) == $typeId)>
                                {{ $typeLibelle }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="date_debut" class="form-label">Date de début <x-required-field-marker /></label>
                    <input type="date" name="date_debut" id="date_debut"
                        value="{{ old('date_debut', $contratMaintenance->date_debut?->format('Y-m-d')) }}"
                        class="form-control" required />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="duree_mois" class="form-label">Durée <x-required-field-marker /></label>
                    <div class="input-group">
                        <input type="number" name="duree_mois" id="duree_mois" min="0" step="1"
                            value="{{ old('duree_mois', $contratMaintenance->duree_mois) }}"
                            class="form-control" required />
                        <span class="input-group-text">mois</span>
                    </div>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="date_fin" class="form-label">Date de fin <x-required-field-marker /></label>
                    <input type="date" name="date_fin" id="date_fin"
                        value="{{ old('date_fin', $contratMaintenance->date_fin?->format('Y-m-d')) }}"
                        class="form-control" required />
                    <div class="form-text">
                        Saisie libre : elle n’est pas recalculée à partir de la durée.
                    </div>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="etat_id" class="form-label">État <x-required-field-marker /></label>
                    <select name="etat_id" id="etat_id" class="form-select" required>
                        <option value="">—</option>
                        @foreach ($etats as $etatId => $etatLibelle)
                            <option value="{{ $etatId }}" @selected(old('etat_id', $contratMaintenance->etat_id) == $etatId)>
                                {{ $etatLibelle }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="commentaire_contractuel" class="form-label">Commentaire contractuel</label>
                    <input type="text" name="commentaire_contractuel" id="commentaire_contractuel" maxlength="100"
                        value="{{ old('commentaire_contractuel', $contratMaintenance->commentaire_contractuel) }}"
                        class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="commentaire_interne" class="form-label">Commentaire interne AXN</label>
                    <input type="text" name="commentaire_interne" id="commentaire_interne" maxlength="100"
                        value="{{ old('commentaire_interne', $contratMaintenance->commentaire_interne) }}"
                        class="form-control" />
                    <div class="form-text">Jamais affiché au client.</div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->
    </div><!-- .card-body -->
</div><!-- .card -->

<div class="card card-outline card-primary mt-3">
    <div class="card-header">
        <h2 class="card-title h5 mb-0">Forfait et facturation</h2>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="duree_forfait_minutes" class="form-label">Quantité vendue par mois</label>
                    <div class="input-group">
                        <input type="number" name="duree_forfait_minutes" id="duree_forfait_minutes" min="0" step="1"
                            value="{{ old('duree_forfait_minutes', $contratMaintenance->duree_forfait_minutes ?? 0) }}"
                            class="form-control" />
                        <span class="input-group-text">min</span>
                    </div>
                    <div class="form-text">
                        {{ duree_heures_minutes((int) old('duree_forfait_minutes', $contratMaintenance->duree_forfait_minutes ?? 0)) }}
                    </div>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="prix_forfait" class="form-label">Prix du forfait</label>
                    <div class="input-group">
                        <input type="number" name="prix_forfait" id="prix_forfait" min="0" step="0.01"
                            value="{{ old('prix_forfait', $contratMaintenance->prix_forfait) }}" class="form-control" />
                        <span class="input-group-text">€ HT</span>
                    </div>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="prix_unitaire_ht" class="form-label">Prix unitaire</label>
                    <div class="input-group">
                        <input type="number" name="prix_unitaire_ht" id="prix_unitaire_ht" min="0" step="0.01"
                            value="{{ old('prix_unitaire_ht', $contratMaintenance->prix_unitaire_ht) }}" class="form-control" />
                        <span class="input-group-text">€ HT</span>
                    </div>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="prix_heure_hors_forfait" class="form-label">Prix horaire hors forfait</label>
                    <div class="input-group">
                        <input type="number" name="prix_heure_hors_forfait" id="prix_heure_hors_forfait" min="0" step="0.01"
                            value="{{ old('prix_heure_hors_forfait', $contratMaintenance->prix_heure_hors_forfait) }}"
                            class="form-control" />
                        <span class="input-group-text">€ HT</span>
                    </div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="periodicite_id" class="form-label">Périodicité de facturation</label>
                    <select name="periodicite_id" id="periodicite_id" class="form-select">
                        <option value="">—</option>
                        @foreach ($periodicites as $periodiciteId => $periodiciteLibelle)
                            <option value="{{ $periodiciteId }}"
                                @selected(old('periodicite_id', $contratMaintenance->periodicite_id) == $periodiciteId)>
                                {{ $periodiciteLibelle }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="paiement_id" class="form-label">Mode de paiement</label>
                    <select name="paiement_id" id="paiement_id" class="form-select">
                        <option value="">—</option>
                        @foreach ($paiements as $paiementId => $paiementLibelle)
                            <option value="{{ $paiementId }}"
                                @selected(old('paiement_id', $contratMaintenance->paiement_id) == $paiementId)>
                                {{ $paiementLibelle }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label class="form-label d-block">Options</label>
                    <div class="form-check form-switch">
                        <input type="checkbox" name="acces_telemaintenance" id="acces_telemaintenance" value="1"
                            class="form-check-input"
                            @checked(old('acces_telemaintenance', $contratMaintenance->acces_telemaintenance)) />
                        <label for="acces_telemaintenance" class="form-check-label">Droit à la télémaintenance</label>
                    </div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->
    </div><!-- .card-body -->
</div><!-- .card -->

<div class="card card-outline card-primary mt-3">
    <div class="card-header">
        <h2 class="card-title h5 mb-0">Solde et dépassement</h2>
    </div>
    <div class="card-body">
        <div class="alert alert-info">
            Ces valeurs alimentent le calcul mensuel du solde. Une fois le suivi d’un mois enregistré,
            ses valeurs font foi et ne sont plus recalculées.
        </div>

        <div class="row">
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="solde_initial_minutes" class="form-label">Solde initial</label>
                    <div class="input-group">
                        <input type="number" name="solde_initial_minutes" id="solde_initial_minutes" step="1"
                            value="{{ old('solde_initial_minutes', $contratMaintenance->solde_initial_minutes ?? 0) }}"
                            class="form-control" />
                        <span class="input-group-text">min</span>
                    </div>
                    <div class="form-text">Peut être négatif (dette d’heures reprise).</div>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="depassement_autorise_minutes" class="form-label">Dépassement autorisé</label>
                    <div class="input-group">
                        <input type="number" name="depassement_autorise_minutes" id="depassement_autorise_minutes" min="0" step="1"
                            value="{{ old('depassement_autorise_minutes', $contratMaintenance->depassement_autorise_minutes ?? 0) }}"
                            class="form-control" />
                        <span class="input-group-text">min</span>
                    </div>
                    <div class="form-text">Usage AXN : deux fois le forfait mensuel.</div>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="plafond_minutes" class="form-label">Plafond de report</label>
                    <div class="input-group">
                        <input type="number" name="plafond_minutes" id="plafond_minutes" min="0" step="1"
                            value="{{ old('plafond_minutes', $contratMaintenance->plafond_minutes ?? 0) }}"
                            class="form-control" />
                        <span class="input-group-text">min</span>
                    </div>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-3">
                <div class="mb-3">
                    <label class="form-label d-block">Règles</label>
                    <div class="form-check form-switch">
                        <input type="checkbox" name="est_plafonne" id="est_plafonne" value="1" class="form-check-input"
                            @checked(old('est_plafonne', $contratMaintenance->exists ? $contratMaintenance->est_plafonne : true)) />
                        <label for="est_plafonne" class="form-check-label">Contrat plafonné</label>
                    </div>
                    <div class="form-check form-switch">
                        <input type="checkbox" name="depassement_facturable" id="depassement_facturable" value="1"
                            class="form-check-input"
                            @checked(old('depassement_facturable', $contratMaintenance->exists ? $contratMaintenance->depassement_facturable : true)) />
                        <label for="depassement_facturable" class="form-check-label">Dépassement facturable</label>
                    </div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->
    </div><!-- .card-body -->
</div><!-- .card -->

<div class="card card-outline card-primary mt-3">
    <div class="card-header">
        <h2 class="card-title h5 mb-0">Envoi du suivi</h2>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="email_envoi_compte_rendu" class="form-label">E-mail d’envoi du compte-rendu</label>
                    <input type="text" name="email_envoi_compte_rendu" id="email_envoi_compte_rendu" maxlength="100"
                        value="{{ old('email_envoi_compte_rendu', $contratMaintenance->email_envoi_compte_rendu) }}"
                        class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="mode_envoi" class="form-label">Mode d’envoi du suivi</label>
                    <select name="mode_envoi" id="mode_envoi" class="form-select">
                        <option value="">—</option>
                        @foreach ($modesEnvoi as $modeValeur => $modeLibelle)
                            <option value="{{ $modeValeur }}"
                                @selected(old('mode_envoi', $contratMaintenance->mode_envoi?->value) == $modeValeur)>
                                {{ $modeLibelle }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->
    </div><!-- .card-body -->
</div><!-- .card -->

@if ($contratMaintenance->exists)
    @include('admin.clients.contrats-maintenance.partials.sites')
@endif

<div class="card mt-3">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div class="btn-group me-auto" role="group">
            <x-btn-save />
            <x-btn-back-list :url="route('admin.clients.contrats-maintenance.list', array_merge(['client' => $client], session('clients-contrats-maintenance-qs', [])))" />
        </div>
        <div class="text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
    </div><!-- .card-body -->
</div><!-- .card -->
