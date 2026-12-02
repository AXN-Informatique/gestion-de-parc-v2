{{--
    Modale d'ajout d'un client (App\Livewire\AjoutClientModal), ouverte par
    l'événement `ouvrir-ajout-client`. Coquille Alpine commune :
    components/modale-livewire.blade.php. Champs, libellés et aides de la fiche
    client (admin/clients/partials/form-sections.blade.php), regroupés en trois
    sections titrées plutôt qu'en cartes, une carte dans une modale doublant
    l'encadrement.
--}}
@php
    $champ = fn (string $nom, string $classe = 'form-control'): string => $classe.($errors->has($nom) ? ' is-invalid' : '');
@endphp
<x-modale-livewire id="ajout-client" evenement="ouvrir-ajout-client" icone="building" taille="modal-xl"
    action="enregistrer" titre="Ajouter un client" libelle-bouton="Créer le client">

    <h3 class="h6 text-body-secondary mb-3">Coordonnées</h3>

    <div class="row">
        <div class="col-md-8">
            <div class="mb-3">
                <label for="ajout-client-raison-sociale" class="form-label">Raison sociale <x-required-field-marker /></label>
                <input type="text" id="ajout-client-raison-sociale" maxlength="100" required
                    wire:model="champs.raison_sociale" class="{{ $champ('raison_sociale') }}" />
                @error('raison_sociale')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
        <div class="col-md-4">
            <div class="mb-3">
                <label for="ajout-client-code-prospect" class="form-label">Code prospect</label>
                <input type="text" id="ajout-client-code-prospect" maxlength="255"
                    wire:model="champs.code_prospect" class="{{ $champ('code_prospect') }}" />
                @error('code_prospect')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
    </div><!-- .row -->

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="ajout-client-adresse" class="form-label">Adresse</label>
                <input type="text" id="ajout-client-adresse" maxlength="100"
                    wire:model="champs.adresse" class="{{ $champ('adresse') }}" />
                @error('adresse')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
        <div class="col-md-2">
            <div class="mb-3">
                <label for="ajout-client-code-postal" class="form-label">Code postal</label>
                <input type="text" id="ajout-client-code-postal" maxlength="5" inputmode="numeric"
                    wire:model="champs.code_postal" class="{{ $champ('code_postal') }}" />
                @error('code_postal')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
        <div class="col-md-4">
            <div class="mb-3">
                <label for="ajout-client-ville" class="form-label">Ville</label>
                <input type="text" id="ajout-client-ville" maxlength="100"
                    wire:model="champs.ville" class="{{ $champ('ville') }}" />
                @error('ville')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
    </div><!-- .row -->

    <div class="row">
        <div class="col-md-3">
            <div class="mb-3">
                <label for="ajout-client-telephone" class="form-label">Téléphone</label>
                <input type="tel" id="ajout-client-telephone" maxlength="10"
                    wire:model="champs.telephone" class="{{ $champ('telephone') }}" />
                @error('telephone')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
        <div class="col-md-3">
            <div class="mb-3">
                <label for="ajout-client-fax" class="form-label">Fax</label>
                <input type="tel" id="ajout-client-fax" maxlength="10"
                    wire:model="champs.fax" class="{{ $champ('fax') }}" />
                @error('fax')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
        <div class="col-md-6">
            <div class="mb-3">
                <label for="ajout-client-site-web" class="form-label">Site internet</label>
                <input type="text" id="ajout-client-site-web" maxlength="100"
                    wire:model="champs.site_web" class="{{ $champ('site_web') }}" />
                @error('site_web')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
    </div><!-- .row -->

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="ajout-client-email" class="form-label">E-mail</label>
                <input type="email" id="ajout-client-email" maxlength="100"
                    wire:model="champs.email" class="{{ $champ('email') }}" />
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
        <div class="col-md-6">
            <div class="mb-3">
                <label for="ajout-client-email-complementaire" class="form-label">E-mail complémentaire</label>
                <input type="email" id="ajout-client-email-complementaire" maxlength="255"
                    wire:model="champs.email_complementaire" class="{{ $champ('email_complementaire') }}" />
                @error('email_complementaire')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">Destinataire supplémentaire des comptes rendus d’intervention.</div>
            </div>
        </div><!-- .col-* -->
    </div><!-- .row -->

    <h3 class="h6 text-body-secondary mt-3 mb-2">Accès extranet</h3>
    <p class="text-body-secondary small mb-3">
        L’accès extranet est porté par l’entreprise : un compte « utilisateur » partagé et,
        en mode « Administrateur + Utilisateur », un second compte « administrateur client ».
    </p>

    <div class="row">
        <div class="col-md-4">
            <div class="mb-3">
                <label for="ajout-client-identifiant" class="form-label">Identifiant de connexion <x-required-field-marker /></label>
                <input type="text" id="ajout-client-identifiant" maxlength="20" autocomplete="off" required
                    wire:model="champs.identifiant_connexion" class="{{ $champ('identifiant_connexion') }}" />
                @error('identifiant_connexion')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
        <div class="col-md-4">
            <div class="mb-3">
                <label for="ajout-client-mot-de-passe" class="form-label">Mot de passe <x-required-field-marker /></label>
                <input type="password" id="ajout-client-mot-de-passe" maxlength="255" autocomplete="new-password" required
                    wire:model="champs.mot_de_passe" class="{{ $champ('mot_de_passe') }}" />
                @error('mot_de_passe')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
        <div class="col-md-4">
            <div class="mb-3">
                <span class="form-label d-block">Mode d’utilisation</span>
                <div class="form-check form-switch">
                    <input type="checkbox" id="ajout-client-complexe" class="form-check-input" wire:model.live="champs.est_complexe" />
                    <label for="ajout-client-complexe" class="form-check-label">Administrateur + Utilisateur</label>
                </div>
                <div class="form-text">Décoché : « Utilisateur seulement ».</div>
            </div>
        </div><!-- .col-* -->
    </div><!-- .row -->

    @if ($champs['est_complexe'])
        <div class="row">
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="ajout-client-identifiant-admin" class="form-label">Identifiant administrateur <x-required-field-marker /></label>
                    <input type="text" id="ajout-client-identifiant-admin" maxlength="20" autocomplete="off" required
                        wire:model="champs.identifiant_connexion_administrateur" class="{{ $champ('identifiant_connexion_administrateur') }}" />
                    @error('identifiant_connexion_administrateur')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="ajout-client-mot-de-passe-admin" class="form-label">Mot de passe administrateur <x-required-field-marker /></label>
                    <input type="password" id="ajout-client-mot-de-passe-admin" maxlength="255" autocomplete="new-password" required
                        wire:model="champs.mot_de_passe_administrateur" class="{{ $champ('mot_de_passe_administrateur') }}" />
                    @error('mot_de_passe_administrateur')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="ajout-client-email-admin" class="form-label">E-mail administrateur <x-required-field-marker /></label>
                    <input type="email" id="ajout-client-email-admin" maxlength="100" required
                        wire:model="champs.email_administrateur" class="{{ $champ('email_administrateur') }}" />
                    @error('email_administrateur')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->
    @endif

    <h3 class="h6 text-body-secondary mt-3 mb-3">Validation de la gestion de parc</h3>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="ajout-client-intervenant" class="form-label">Intervenant AXN validateur</label>
                <div wire:ignore x-data x-init="window.virtualSelect.lier($refs.liste, $wire, 'champs.intervenant_validateur_id')">
                    <select id="ajout-client-intervenant" class="form-select" x-ref="liste" data-virtual-select="off">
                        <option value="">—</option>
                        @foreach ($intervenants as $intervenantId => $intervenantNom)
                            <option value="{{ $intervenantId }}">{{ $intervenantNom }}</option>
                        @endforeach
                    </select>
                </div>
                @error('intervenant_validateur_id')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
        <div class="col-md-6">
            <div class="mb-3">
                <label for="ajout-client-date-validation" class="form-label">Date de validation</label>
                <input type="date" id="ajout-client-date-validation"
                    wire:model="champs.date_validation" class="{{ $champ('date_validation') }}" />
                @error('date_validation')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
    </div><!-- .row -->
</x-modale-livewire>
