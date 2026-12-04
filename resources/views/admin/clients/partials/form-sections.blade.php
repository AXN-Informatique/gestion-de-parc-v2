@php($niveauTitre = $niveauTitre ?? 2)
<div class="form-sections">
    <div class="card" id="fiche-edit-coordonnees">
        <div class="card-header card-section-header">
            <h{{ $niveauTitre }} class="card-title h5 mb-0">Coordonnées</h{{ $niveauTitre }}>
            <span class="card-meta">Identité et moyens de contact du client</span>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="raison_sociale" class="form-label">Raison sociale <x-required-field-marker /></label>
                        <input type="text" name="raison_sociale" id="raison_sociale" maxlength="100"
                            value="{{ old('raison_sociale', $client->raison_sociale) }}"
                            @class(['form-control', 'is-invalid' => $errors->has('raison_sociale')]) required />
                        @error('raison_sociale')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div><!-- .col-* -->
                <div class="col-md-3">
                    <div class="mb-3">
                        <label for="code_prospect" class="form-label">Code prospect</label>
                        <input type="text" name="code_prospect" id="code_prospect" maxlength="255"
                            value="{{ old('code_prospect', $client->code_prospect) }}"
                            @class(['form-control', 'is-invalid' => $errors->has('code_prospect')]) />
                        @error('code_prospect')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div><!-- .col-* -->
            </div><!-- .row -->

            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="adresse" class="form-label">Adresse</label>
                        <input type="text" name="adresse" id="adresse" maxlength="100"
                            value="{{ old('adresse', $client->adresse) }}"
                            @class(['form-control', 'is-invalid' => $errors->has('adresse')]) />
                        @error('adresse')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div><!-- .col-* -->
                <div class="col-md-2">
                    <div class="mb-3">
                        <label for="code_postal" class="form-label">Code postal</label>
                        <input type="text" name="code_postal" id="code_postal" maxlength="5"
                            value="{{ old('code_postal', $client->code_postal) }}"
                            @class(['form-control', 'is-invalid' => $errors->has('code_postal')]) />
                        @error('code_postal')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div><!-- .col-* -->
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="ville" class="form-label">Ville</label>
                        <input type="text" name="ville" id="ville" maxlength="100"
                            value="{{ old('ville', $client->ville) }}"
                            @class(['form-control', 'is-invalid' => $errors->has('ville')]) />
                        @error('ville')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div><!-- .col-* -->
            </div><!-- .row -->

            <div class="row">
                <div class="col-md-3">
                    <div class="mb-3">
                        <label for="telephone" class="form-label">Téléphone</label>
                        <input type="text" name="telephone" id="telephone" maxlength="10"
                            value="{{ old('telephone', $client->telephone) }}"
                            @class(['form-control', 'is-invalid' => $errors->has('telephone')]) />
                        @error('telephone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div><!-- .col-* -->
                <div class="col-md-3">
                    <div class="mb-3">
                        <label for="fax" class="form-label">Fax</label>
                        <input type="text" name="fax" id="fax" maxlength="10"
                            value="{{ old('fax', $client->fax) }}"
                            @class(['form-control', 'is-invalid' => $errors->has('fax')]) />
                        @error('fax')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div><!-- .col-* -->
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="site_web" class="form-label">Site internet</label>
                        <input type="text" name="site_web" id="site_web" maxlength="100"
                            value="{{ old('site_web', $client->site_web) }}"
                            @class(['form-control', 'is-invalid' => $errors->has('site_web')]) />
                        @error('site_web')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div><!-- .col-* -->
            </div><!-- .row -->

            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="email" class="form-label">E-mail</label>
                        <input type="email" name="email" id="email" maxlength="100"
                            value="{{ old('email', $client->email) }}"
                            @class(['form-control', 'is-invalid' => $errors->has('email')]) />
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div><!-- .col-* -->
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="email_complementaire" class="form-label">E-mail complémentaire</label>
                        <input type="email" name="email_complementaire" id="email_complementaire" maxlength="255"
                            value="{{ old('email_complementaire', $client->email_complementaire) }}"
                            @class(['form-control', 'is-invalid' => $errors->has('email_complementaire')]) />
                        @error('email_complementaire')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Destinataire supplémentaire des comptes rendus d’intervention.</div>
                    </div>
                </div><!-- .col-* -->
                @if ($client->exists)
                    <div class="col-md-4">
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

    {{-- Pré-remplissage des mots de passe (déchiffrés, cast `encrypted`) réservé à
         la permission `view client passwords` : sans elle, la valeur n'atteint
         jamais le HTML et un champ vide conserve le mot de passe actuel. --}}
    @php($motsDePasseVisibles = $client->exists && (bool) auth()->user()?->can('view client passwords'))

    <div class="card" id="fiche-edit-acces-extranet">
        <div class="card-header card-section-header">
            <h{{ $niveauTitre }} class="card-title h5 mb-0">Accès extranet</h{{ $niveauTitre }}>
            <span class="card-meta">Comptes de connexion du client</span>
        </div>
        <div class="card-body">
            <p class="text-body-secondary">
                L’accès extranet est porté par l’entreprise : un compte « utilisateur » partagé et,
                en mode « Administrateur + Utilisateur », un second compte « administrateur client ».
            </p>

            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="identifiant_connexion" class="form-label">Identifiant de connexion <x-required-field-marker /></label>
                        <input type="text" name="identifiant_connexion" id="identifiant_connexion" maxlength="20"
                            value="{{ old('identifiant_connexion', $client->identifiant_connexion) }}"
                            @class(['form-control', 'is-invalid' => $errors->has('identifiant_connexion')])
                            autocomplete="off" required />
                        @error('identifiant_connexion')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div><!-- .col-* -->
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="mot_de_passe" class="form-label">
                            Mot de passe
                            @unless ($client->exists)
                                <x-required-field-marker />
                            @endunless
                        </label>
                        <div @class(['input-group', 'has-validation' => $errors->has('mot_de_passe')])>
                            <input type="password" name="mot_de_passe" id="mot_de_passe" maxlength="255"
                                value="{{ $motsDePasseVisibles ? $client->mot_de_passe : '' }}"
                                @class(['form-control', 'is-invalid' => $errors->has('mot_de_passe')])
                                autocomplete="new-password" @required(! $client->exists) />
                            <button type="button" class="input-group-text" data-secret-toggle="#mot_de_passe"
                                aria-pressed="false" aria-label="Afficher le mot de passe">
                                <i class="fa-light fa-eye" aria-hidden="true"></i>
                            </button>
                            @error('mot_de_passe')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        @if ($client->exists && ! $motsDePasseVisibles)
                            <div class="form-text">Laisser vide pour conserver le mot de passe actuel.</div>
                        @endif
                    </div>
                </div><!-- .col-* -->
                <div class="col-md-4">
                    <div class="mb-3">
                        <span class="form-label d-block">Mode d’utilisation</span>
                        <div class="form-check form-switch">
                            <input type="checkbox" name="est_complexe" id="est_complexe" value="1"
                                class="form-check-input" @checked(old('est_complexe', $client->est_complexe)) />
                            <label for="est_complexe" class="form-check-label">Administrateur + Utilisateur</label>
                        </div>
                        <div class="form-text">Décoché : « Utilisateur seulement ».</div>
                    </div>
                </div><!-- .col-* -->
            </div><!-- .row -->

            <div id="compte-administrateur-client" data-visible-si="#est_complexe"
                @class(['collapse', 'show' => old('est_complexe', $client->est_complexe)])>
            <hr>

            <p class="text-body-secondary">
                Compte administrateur client — à renseigner uniquement en mode
                « Administrateur + Utilisateur ».
            </p>

            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="identifiant_connexion_administrateur" class="form-label">Identifiant administrateur</label>
                        <input type="text" name="identifiant_connexion_administrateur" id="identifiant_connexion_administrateur"
                            maxlength="20" value="{{ old('identifiant_connexion_administrateur', $client->identifiant_connexion_administrateur) }}"
                            @class(['form-control', 'is-invalid' => $errors->has('identifiant_connexion_administrateur')])
                            autocomplete="off" />
                        @error('identifiant_connexion_administrateur')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div><!-- .col-* -->
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="mot_de_passe_administrateur" class="form-label">Mot de passe administrateur</label>
                        <div @class(['input-group', 'has-validation' => $errors->has('mot_de_passe_administrateur')])>
                            <input type="password" name="mot_de_passe_administrateur" id="mot_de_passe_administrateur"
                                maxlength="255" value="{{ $motsDePasseVisibles ? $client->mot_de_passe_administrateur : '' }}"
                                @class(['form-control', 'is-invalid' => $errors->has('mot_de_passe_administrateur')])
                                autocomplete="new-password" />
                            <button type="button" class="input-group-text" data-secret-toggle="#mot_de_passe_administrateur"
                                aria-pressed="false" aria-label="Afficher le mot de passe">
                                <i class="fa-light fa-eye" aria-hidden="true"></i>
                            </button>
                            @error('mot_de_passe_administrateur')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        @if ($client->exists && ! $motsDePasseVisibles)
                            <div class="form-text">Laisser vide pour conserver le mot de passe actuel.</div>
                        @endif
                    </div>
                </div><!-- .col-* -->
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="email_administrateur" class="form-label">E-mail administrateur</label>
                        <input type="email" name="email_administrateur" id="email_administrateur" maxlength="100"
                            value="{{ old('email_administrateur', $client->email_administrateur) }}"
                            @class(['form-control', 'is-invalid' => $errors->has('email_administrateur')]) />
                        @error('email_administrateur')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div><!-- .col-* -->
            </div><!-- .row -->
            </div><!-- #compte-administrateur-client -->
        </div><!-- .card-body -->
    </div><!-- .card -->

    <div class="card" id="fiche-edit-validation">
        <div class="card-header card-section-header">
            <h{{ $niveauTitre }} class="card-title h5 mb-0">Validation de la gestion de parc</h{{ $niveauTitre }}>
            <span class="card-meta">Intervenant AXN et date de validation</span>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="intervenant_validateur_id" class="form-label">Intervenant AXN validateur</label>
                        <select name="intervenant_validateur_id" id="intervenant_validateur_id"
                            @class(['form-select', 'is-invalid' => $errors->has('intervenant_validateur_id')])>
                            <option value="">—</option>
                            @foreach ($intervenants as $intervenantId => $intervenantNom)
                                <option value="{{ $intervenantId }}"
                                    @selected(old('intervenant_validateur_id', $client->intervenant_validateur_id) == $intervenantId)>
                                    {{ $intervenantNom }}
                                </option>
                            @endforeach
                        </select>
                        @error('intervenant_validateur_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div><!-- .col-* -->
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="date_validation" class="form-label">Date de validation</label>
                        <input type="date" name="date_validation" id="date_validation"
                            value="{{ old('date_validation', $client->date_validation?->format('Y-m-d')) }}"
                            @class(['form-control', 'is-invalid' => $errors->has('date_validation')]) />
                        @error('date_validation')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div><!-- .col-* -->
            </div><!-- .row -->
        </div><!-- .card-body -->
    </div><!-- .card -->
</div>
