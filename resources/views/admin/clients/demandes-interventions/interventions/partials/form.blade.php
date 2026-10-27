<div class="card mb-3">
    <div class="card-header card-section-header">
        <h2 class="card-title h5 mb-0">Compte-rendu</h2>
        <span class="card-meta">Date, sujet, nature et texte de l’intervention</span>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="date_realisation" class="form-label">
                        Date de réalisation <x-required-field-marker />
                    </label>
                    <input type="date" name="date_realisation" id="date_realisation" required
                        value="{{ old('date_realisation', $intervention->date_realisation?->format('Y-m-d')) }}"
                        class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="sujet" class="form-label">Sujet</label>
                    <select name="sujet" id="sujet" class="form-select">
                        <option value="">—</option>
                        @foreach ($sujets as $sujet)
                            <option value="{{ $sujet }}" @selected(old('sujet', $intervention->sujet) === $sujet)>
                                {{ $sujet }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label class="form-label d-block">Nature de l’intervention</label>
                    <div class="form-check form-check-inline">
                        <input type="checkbox" name="est_installation" id="est_installation" value="1"
                            class="form-check-input"
                            @checked(old('est_installation', $intervention->est_installation)) />
                        <label for="est_installation" class="form-check-label">Installation</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input type="checkbox" name="est_maintenance" id="est_maintenance" value="1"
                            class="form-check-input"
                            @checked(old('est_maintenance', $intervention->est_maintenance)) />
                        <label for="est_maintenance" class="form-check-label">Maintenance</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input type="checkbox" name="est_formation" id="est_formation" value="1"
                            class="form-check-input"
                            @checked(old('est_formation', $intervention->est_formation)) />
                        <label for="est_formation" class="form-check-label">Formation</label>
                    </div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="objet_compte_rendu_id" class="form-label">Objet de compte-rendu</label>
                    <select name="objet_compte_rendu_id" id="objet_compte_rendu_id" class="form-select">
                        <option value="">—</option>
                        @foreach ($objetsCompteRendu as $objetId => $objetLibelle)
                            <option value="{{ $objetId }}"
                                @selected(old('objet_compte_rendu_id', $intervention->objet_compte_rendu_id) == $objetId)>
                                {{ $objetLibelle }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">
                        <a href="{!! route('admin.clients.objets-compte-rendu.list', $client) !!}">
                            Gérer le référentiel de ce client
                        </a>
                    </div>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="client_logiciel_id" class="form-label">Logiciel concerné</label>
                    <select name="client_logiciel_id" id="client_logiciel_id" class="form-select">
                        <option value="">—</option>
                        @foreach ($logiciels as $logicielId => $logicielNom)
                            <option value="{{ $logicielId }}"
                                @selected(old('client_logiciel_id', $intervention->client_logiciel_id) == $logicielId)>
                                {{ $logicielNom }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">Renseigné lorsque le sujet est « Logiciel ».</div>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="site_id" class="form-label">Site d’intervention</label>
                    <select name="site_id" id="site_id" class="form-select">
                        <option value="">—</option>
                        @foreach ($sites as $siteId => $siteNom)
                            <option value="{{ $siteId }}"
                                @selected(old('site_id', $intervention->site_id) == $siteId)>
                                {{ $siteNom }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-12">
                <div class="mb-3">
                    <label for="compte_rendu" class="form-label">Compte-rendu</label>
                    <textarea name="compte_rendu" id="compte_rendu" rows="10" class="form-control">{{ old('compte_rendu', $intervention->compte_rendu) }}</textarea>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="pieces_vendues" class="form-label">Pièces de vente</label>
                    <input type="text" name="pieces_vendues" id="pieces_vendues" maxlength="250"
                        value="{{ old('pieces_vendues', $intervention->pieces_vendues) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="duree_trajet_minutes" class="form-label">Temps de trajet (minutes)</label>
                    <input type="number" name="duree_trajet_minutes" id="duree_trajet_minutes" min="0" step="1"
                        value="{{ old('duree_trajet_minutes', $intervention->duree_trajet_minutes ?? 0) }}"
                        class="form-control" />
                    <div class="form-text">
                        Saisi une seule fois pour l’intervention, il s’ajoute aux temps de chaque intervenant.
                    </div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-12">
                <div class="mb-3">
                    <label for="commentaire_interne" class="form-label">
                        Commentaire interne AXN
                        <i class="fa-light fa-eye-slash text-body-secondary" title="Jamais affiché au client"></i>
                    </label>
                    <textarea name="commentaire_interne" id="commentaire_interne" rows="4" class="form-control">{{ old('commentaire_interne', $intervention->commentaire_interne) }}</textarea>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->
    </div><!-- .card-body -->
</div><!-- .card -->

<div class="card mb-3">
    <div class="card-header card-section-header">
        <h2 class="card-title h5 mb-0">Contrat de maintenance</h2>
        <span class="card-meta">Rattachement et décompte</span>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="contrat_maintenance_id" class="form-label">N° de contrat (identifiant)</label>
                    <input type="number" name="contrat_maintenance_id" id="contrat_maintenance_id" min="1" step="1"
                        value="{{ old('contrat_maintenance_id', $intervention->contrat_maintenance_id) }}"
                        class="form-control" />
                    <div class="form-text">
                        Saisie temporaire : la liste des contrats et le contrôle de période arriveront avec la
                        migration du domaine « Contrats de maintenance ».
                    </div>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label class="form-label d-block">Décompte</label>
                    <div class="form-check form-switch">
                        <input type="checkbox" name="hors_decompte_contrat_maintenance"
                            id="hors_decompte_contrat_maintenance" value="1" class="form-check-input"
                            @checked(old('hors_decompte_contrat_maintenance', $intervention->hors_decompte_contrat_maintenance)) />
                        <label for="hors_decompte_contrat_maintenance" class="form-check-label">
                            Hors décompte du contrat
                        </label>
                    </div>
                </div>
            </div><!-- .col-* -->
            @if ($intervention->exists)
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Envoi par e-mail</label>
                        <input type="text" class="form-control-plaintext"
                            value="{{ $intervention->date_envoi_mail?->format('d/m/Y') ?: 'jamais envoyée' }}"
                            readonly />
                        @if ($intervention->destinataires_mail)
                            <div class="form-text">Destinataires : {{ $intervention->destinataires_mail }}</div>
                        @endif
                    </div>
                </div><!-- .col-* -->
            @endif
        </div><!-- .row -->
    </div><!-- .card-body -->
</div><!-- .card -->

<div class="card mt-3">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div class="btn-group me-auto" role="group">
            <x-btn-save />
            <x-btn-back :url="route('admin.clients.demandes-interventions.edit', [$client, $demande])"
                text="Retour à la demande" />
        </div>
        <div class="text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
    </div><!-- .card-body -->
</div><!-- .card -->
