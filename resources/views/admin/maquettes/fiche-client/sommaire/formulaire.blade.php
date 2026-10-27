<div class="card fiche-sommaire__ancre" id="coordonnees">
    <div class="card-header card-section-header">
        <h2 class="card-title h5 mb-0">Coordonnées</h2>
        <span class="card-meta">Identité et moyens de contact du client</span>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-12 col-sm-6">
                <div class="mb-3">
                    <label for="raison_sociale" class="form-label">Raison sociale <x-required-field-marker /></label>
                    <input type="text" name="raison_sociale" id="raison_sociale" maxlength="100"
                        value="{{ $client->raison_sociale }}"
                        class="form-control" required />
                </div>
            </div><!-- .col-* -->
            <div class="col-6 col-sm-6">
                <div class="mb-3">
                    <label for="code_prospect" class="form-label">Code prospect</label>
                    <input type="text" name="code_prospect" id="code_prospect" maxlength="255"
                        value="{{ $client->code_prospect }}"
                        class="form-control" />
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-12 col-sm-6">
                <div class="mb-3">
                    <label for="adresse" class="form-label">Adresse</label>
                    <input type="text" name="adresse" id="adresse" maxlength="100"
                        value="{{ $client->adresse }}"
                        class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-6 col-sm-6">
                <div class="mb-3">
                    <label for="code_postal" class="form-label">Code postal</label>
                    <input type="text" name="code_postal" id="code_postal" maxlength="5"
                        value="{{ $client->code_postal }}"
                        class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-12 col-sm-6">
                <div class="mb-3">
                    <label for="ville" class="form-label">Ville</label>
                    <input type="text" name="ville" id="ville" maxlength="100"
                        value="{{ $client->ville }}"
                        class="form-control" />
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-6 col-sm-6">
                <div class="mb-3">
                    <label for="telephone" class="form-label">Téléphone</label>
                    <input type="text" name="telephone" id="telephone" maxlength="10"
                        value="{{ $client->telephone }}"
                        class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-6 col-sm-6">
                <div class="mb-3">
                    <label for="fax" class="form-label">Fax</label>
                    <input type="text" name="fax" id="fax" maxlength="10"
                        value="{{ $client->fax }}"
                        class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-12 col-sm-6">
                <div class="mb-3">
                    <label for="site_web" class="form-label">Site internet</label>
                    <input type="text" name="site_web" id="site_web" maxlength="100"
                        value="{{ $client->site_web }}"
                        class="form-control" />
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-12 col-sm-6">
                <div class="mb-3">
                    <label for="email" class="form-label">E-mail</label>
                    <input type="email" name="email" id="email" maxlength="100"
                        value="{{ $client->email }}"
                        class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-12 col-sm-6">
                <div class="mb-3">
                    <label for="email_complementaire" class="form-label">E-mail complémentaire</label>
                    <input type="email" name="email_complementaire" id="email_complementaire" maxlength="255"
                        value="{{ $client->email_complementaire }}"
                        class="form-control" />
                    <div class="form-text">Destinataire supplémentaire des comptes rendus d’intervention.</div>
                </div>
            </div><!-- .col-* -->
            @if ($client->exists)
                <div class="col-12 col-sm-6">
                    <div class="mb-3">
                        <label for="date_creation" class="form-label">Date de création</label>
                        <input type="text" id="date_creation" class="form-control" readonly disabled
                            value="{{ $client->date_creation?->format('d/m/Y') }}" />
                        <div class="form-text">Fixée automatiquement à la création, non modifiable.</div>
                    </div>
                </div><!-- .col-* -->
            @endif
        </div><!-- .row -->
    </div><!-- .card-body -->
</div><!-- .card -->

<div class="card mt-3 fiche-sommaire__ancre" id="acces-extranet">
    <div class="card-header card-section-header">
        <h2 class="card-title h5 mb-0">Accès extranet</h2>
        <span class="card-meta">Comptes de connexion du client</span>
    </div>
    <div class="card-body">
        <p class="text-body-secondary">
            L’accès extranet est porté par l’entreprise : un compte « utilisateur » partagé et,
            en mode « Administrateur + Utilisateur », un second compte « administrateur client ».
        </p>

        <div class="row">
            <div class="col-12 col-sm-6">
                <div class="mb-3">
                    <label for="identifiant_connexion" class="form-label">Identifiant de connexion <x-required-field-marker /></label>
                    <input type="text" name="identifiant_connexion" id="identifiant_connexion" maxlength="20"
                        value="{{ $client->identifiant_connexion }}"
                        class="form-control"
                        autocomplete="off" required />
                </div>
            </div><!-- .col-* -->
            <div class="col-12 col-sm-6">
                <div class="mb-3">
                    <label for="mot_de_passe" class="form-label">
                        Mot de passe
                        @unless ($client->exists)
                            <x-required-field-marker />
                        @endunless
                    </label>
                    <input type="password" name="mot_de_passe" id="mot_de_passe" maxlength="255"
                        class="form-control"
                        autocomplete="new-password" @required(! $client->exists) />
                    @if ($client->exists)
                        <div class="form-text">Laisser vide pour conserver le mot de passe actuel.</div>
                    @endif
                </div>
            </div><!-- .col-* -->
            <div class="col-12 col-sm-6">
                <div class="mb-3">
                    <span class="form-label d-block">Mode d’utilisation</span>
                    <div class="form-check form-switch">
                        <input type="checkbox" name="est_complexe" id="est_complexe" value="1"
                            class="form-check-input" @checked($client->est_complexe) />
                        <label for="est_complexe" class="form-check-label">Administrateur + Utilisateur</label>
                    </div>
                    <div class="form-text">Décoché : « Utilisateur seulement ».</div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <hr>

        <p class="text-body-secondary">
            Compte administrateur client — à renseigner uniquement en mode
            « Administrateur + Utilisateur ».
        </p>

        <div class="row">
            <div class="col-12 col-sm-6">
                <div class="mb-3">
                    <label for="identifiant_connexion_administrateur" class="form-label">Identifiant administrateur</label>
                    <input type="text" name="identifiant_connexion_administrateur" id="identifiant_connexion_administrateur"
                        maxlength="20" value="{{ $client->identifiant_connexion_administrateur }}"
                        class="form-control"
                        autocomplete="off" />
                </div>
            </div><!-- .col-* -->
            <div class="col-12 col-sm-6">
                <div class="mb-3">
                    <label for="mot_de_passe_administrateur" class="form-label">Mot de passe administrateur</label>
                    <input type="password" name="mot_de_passe_administrateur" id="mot_de_passe_administrateur"
                        maxlength="255" class="form-control"
                        autocomplete="new-password" />
                    @if ($client->exists)
                        <div class="form-text">Laisser vide pour conserver le mot de passe actuel.</div>
                    @endif
                </div>
            </div><!-- .col-* -->
            <div class="col-12 col-sm-6">
                <div class="mb-3">
                    <label for="email_administrateur" class="form-label">E-mail administrateur</label>
                    <input type="email" name="email_administrateur" id="email_administrateur" maxlength="100"
                        value="{{ $client->email_administrateur }}"
                        class="form-control" />
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->
    </div><!-- .card-body -->
</div><!-- .card -->

<div class="card mt-3 fiche-sommaire__ancre" id="validation">
    <div class="card-header card-section-header">
        <h2 class="card-title h5 mb-0">Validation de la gestion de parc</h2>
        <span class="card-meta">Intervenant AXN et date de validation</span>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-12 col-sm-6">
                <div class="mb-3">
                    <label for="intervenant_validateur_id" class="form-label">Intervenant AXN validateur</label>
                    <select name="intervenant_validateur_id" id="intervenant_validateur_id"
                        class="form-select">
                        <option value="">—</option>
                        @foreach ($intervenants as $intervenantId => $intervenantNom)
                            <option value="{{ $intervenantId }}"
                                @selected($client->intervenant_validateur_id == $intervenantId)>
                                {{ $intervenantNom }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div><!-- .col-* -->
            <div class="col-12 col-sm-6">
                <div class="mb-3">
                    <label for="date_validation" class="form-label">Date de validation</label>
                    <input type="date" name="date_validation" id="date_validation"
                        value="{{ $client->date_validation?->format('Y-m-d') }}"
                        class="form-control" />
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->
    </div><!-- .card-body -->
</div><!-- .card -->

