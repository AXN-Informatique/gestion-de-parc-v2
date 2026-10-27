<div class="card card-outline card-primary">
    <div class="card-header">
        <h2 class="card-title h5 mb-0">Identité</h2>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="nom" class="form-label">Nom <x-required-field-marker /></label>
                    <input type="text" name="nom" id="nom" maxlength="50"
                        value="{{ old('nom', $utilisateur->nom) }}" class="form-control" required />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="prenom" class="form-label">Prénom</label>
                    <input type="text" name="prenom" id="prenom" maxlength="50"
                        value="{{ old('prenom', $utilisateur->prenom) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="service_id" class="form-label">Service</label>
                    <select name="service_id" id="service_id" class="form-select">
                        <option value="">—</option>
                        @foreach ($services as $serviceId => $serviceNom)
                            <option value="{{ $serviceId }}"
                                @selected(old('service_id', $utilisateur->service_id) == $serviceId)>
                                {{ $serviceNom }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="telephone" class="form-label">Téléphone</label>
                    <input type="text" name="telephone" id="telephone" maxlength="10"
                        value="{{ old('telephone', $utilisateur->telephone) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="fax" class="form-label">Fax</label>
                    <input type="text" name="fax" id="fax" maxlength="10"
                        value="{{ old('fax', $utilisateur->fax) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="email" class="form-label">E-mail</label>
                    <input type="email" name="email" id="email" maxlength="100"
                        value="{{ old('email', $utilisateur->email) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
            @if ($utilisateur->exists)
                <div class="col-md-2">
                    <div class="mb-3">
                        <label class="form-label d-block">Actif</label>
                        <div class="form-check form-switch">
                            <input type="checkbox" name="actif" id="actif" value="1" class="form-check-input"
                                @checked(old('actif', $utilisateur->actif)) />
                            <label for="actif" class="form-check-label">Actif</label>
                        </div>
                    </div>
                </div><!-- .col-* -->
            @endif
        </div><!-- .row -->
    </div><!-- .card-body -->
</div><!-- .card -->

<div class="card card-outline card-primary mt-3">
    <div class="card-header">
        <h2 class="card-title h5 mb-0">
            <i class="fa-light fa-shield-halved" title="Mot de passe chiffré en base"></i>
            Session du poste
        </h2>
    </div>
    <div class="card-body">
        <p class="text-body-secondary">Mot de passe chiffré en base (consultable par le support AXN). L'identifiant, comme dans l'ancien outil, n'est pas chiffré.</p>
        <div class="row">
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="identifiant_session" class="form-label">Identifiant de session</label>
                    <input type="text" name="identifiant_session" id="identifiant_session"
                        value="{{ old('identifiant_session', $utilisateur->identifiant_session) }}"
                        class="form-control" autocomplete="off" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="mot_de_passe_session" class="form-label">Mot de passe de session</label>
                    <input type="text" name="mot_de_passe_session" id="mot_de_passe_session"
                        value="{{ old('mot_de_passe_session', $utilisateur->mot_de_passe_session) }}"
                        class="form-control" autocomplete="off" />
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-8">
                <div class="mb-3">
                    <label for="notes" class="form-label">Commentaire</label>
                    <textarea name="notes" id="notes" rows="3" class="form-control">{{ old('notes', $utilisateur->notes) }}</textarea>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->
    </div><!-- .card-body -->
</div><!-- .card -->

<div class="card card-outline card-primary mt-3">
    <div class="card-header">
        <h2 class="card-title h5 mb-0">
            <i class="fa-light fa-shield-halved" title="Données chiffrées en base"></i>
            Compte de messagerie
        </h2>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="email_messagerie" class="form-label">Adresse de messagerie</label>
                    <input type="email" name="email_messagerie" id="email_messagerie" maxlength="250"
                        value="{{ old('email_messagerie', $utilisateur->email_messagerie) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="identifiant_messagerie" class="form-label">Nom de compte</label>
                    <input type="text" name="identifiant_messagerie" id="identifiant_messagerie"
                        value="{{ old('identifiant_messagerie', $utilisateur->identifiant_messagerie) }}"
                        class="form-control" autocomplete="off" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="mot_de_passe_messagerie" class="form-label">Mot de passe</label>
                    <input type="text" name="mot_de_passe_messagerie" id="mot_de_passe_messagerie"
                        value="{{ old('mot_de_passe_messagerie', $utilisateur->mot_de_passe_messagerie) }}"
                        class="form-control" autocomplete="off" />
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="alias_messagerie" class="form-label">Alias</label>
                    <textarea name="alias_messagerie" id="alias_messagerie" rows="3"
                        class="form-control">{{ old('alias_messagerie', $utilisateur->alias_messagerie) }}</textarea>
                    <div class="form-text">Format : <code>alias =&gt; user</code>.</div>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="redirections_messagerie" class="form-label">Redirections</label>
                    <textarea name="redirections_messagerie" id="redirections_messagerie" rows="3"
                        class="form-control">{{ old('redirections_messagerie', $utilisateur->redirections_messagerie) }}</textarea>
                    <div class="form-text">Format : <code>user =&gt; user@exemple.fr</code>.</div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-8">
                <div class="mb-3">
                    <label for="notes_messagerie" class="form-label">Commentaire messagerie</label>
                    <textarea name="notes_messagerie" id="notes_messagerie" rows="3"
                        class="form-control">{{ old('notes_messagerie', $utilisateur->notes_messagerie) }}</textarea>
                    <div class="form-text">Ou autres comptes POP.</div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->
    </div><!-- .card-body -->
</div><!-- .card -->

<div class="card mt-3">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div class="btn-group me-auto" role="group">
            <x-btn-save />
            <x-btn-back-list :url="route('admin.clients.utilisateurs.list', array_merge(['client' => $client], session('clients-utilisateurs-qs', [])))" />
        </div>
        <div class="text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
    </div><!-- .card-body -->
</div><!-- .card -->
