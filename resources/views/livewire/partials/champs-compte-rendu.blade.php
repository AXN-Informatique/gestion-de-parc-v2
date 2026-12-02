{{--
    Champs d'un compte-rendu d'intervention (wire:model="champs.*"), partagés par
    la modale d'ajout (AjoutCompteRenduModal) et le volet de l'espace « Suivi »
    (SuiviDemandeModal).

    Variables : $champs, $sujets, $objetsCompteRendu, $logiciels, $sites, $client,
    $cle (change à chaque nouveau formulaire : les listes Virtual Select, hors
    morphing Livewire, sont alors recréées avec la valeur sélectionnée),
    $prefixe (identifiants des champs), $colonne (classe des champs groupés par
    trois, plus étroite dans le volet).
--}}
@php
    $cle ??= 'ajout';
    $prefixe ??= 'ajout-cr';
    $colonne ??= 'col-md-4';
    $liste = fn (string $champ): string => "window.virtualSelect.lier(\$refs.liste, \$wire, 'champs.{$champ}')";
@endphp
<h3 class="h6 text-body-secondary mb-3">Compte-rendu</h3>

<div class="row">
    <div class="{{ $colonne }}">
        <div class="mb-3">
            <label for="{{ $prefixe }}-date" class="form-label">Date de réalisation <x-required-field-marker /></label>
            <input type="date" id="{{ $prefixe }}-date" required wire:model="champs.date_realisation"
                class="form-control @error('date_realisation') is-invalid @enderror" />
            @error('date_realisation')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div><!-- .col-* -->
    <div class="{{ $colonne }}">
        <div class="mb-3">
            <label for="{{ $prefixe }}-sujet" class="form-label">Sujet</label>
            <div wire:ignore wire:key="liste-sujet-{{ $cle }}" x-data x-init="{{ $liste('sujet') }}">
                <select id="{{ $prefixe }}-sujet" class="form-select" x-ref="liste" data-virtual-select="off">
                    <option value="">—</option>
                    @foreach ($sujets as $sujet)
                        <option value="{{ $sujet }}" @selected(($champs['sujet'] ?? '') === $sujet)>{{ $sujet }}</option>
                    @endforeach
                </select>
            </div>
            @error('sujet')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div><!-- .col-* -->
    <div class="{{ $colonne }}">
        <div class="mb-3">
            <label class="form-label d-block">Nature de l’intervention</label>
            <div class="form-check form-check-inline">
                <input type="checkbox" id="{{ $prefixe }}-installation" class="form-check-input" wire:model="champs.est_installation" />
                <label for="{{ $prefixe }}-installation" class="form-check-label">Installation</label>
            </div>
            <div class="form-check form-check-inline">
                <input type="checkbox" id="{{ $prefixe }}-maintenance" class="form-check-input" wire:model="champs.est_maintenance" />
                <label for="{{ $prefixe }}-maintenance" class="form-check-label">Maintenance</label>
            </div>
            <div class="form-check form-check-inline">
                <input type="checkbox" id="{{ $prefixe }}-formation" class="form-check-input" wire:model="champs.est_formation" />
                <label for="{{ $prefixe }}-formation" class="form-check-label">Formation</label>
            </div>
        </div>
    </div><!-- .col-* -->
</div><!-- .row -->

<div class="row">
    <div class="{{ $colonne }}">
        <div class="mb-3">
            <label for="{{ $prefixe }}-objet" class="form-label">Objet de compte-rendu</label>
            <div wire:ignore wire:key="liste-objet_compte_rendu_id-{{ $cle }}" x-data x-init="{{ $liste('objet_compte_rendu_id') }}">
                <select id="{{ $prefixe }}-objet" class="form-select" x-ref="liste" data-virtual-select="off">
                    <option value="">—</option>
                    @foreach ($objetsCompteRendu as $objetId => $objetLibelle)
                        <option value="{{ $objetId }}" @selected((string) ($champs['objet_compte_rendu_id'] ?? '') === (string) $objetId)>{{ $objetLibelle }}</option>
                    @endforeach
                </select>
            </div>
            @error('objet_compte_rendu_id')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
            <div class="form-text">
                <a href="{!! route('admin.clients.objets-compte-rendu.list', $client) !!}">Gérer le référentiel de ce client</a>
            </div>
        </div>
    </div><!-- .col-* -->
    <div class="{{ $colonne }}">
        <div class="mb-3">
            <label for="{{ $prefixe }}-logiciel" class="form-label">Logiciel concerné</label>
            <div wire:ignore wire:key="liste-client_logiciel_id-{{ $cle }}" x-data x-init="{{ $liste('client_logiciel_id') }}">
                <select id="{{ $prefixe }}-logiciel" class="form-select" x-ref="liste" data-virtual-select="off">
                    <option value="">—</option>
                    @foreach ($logiciels as $logicielId => $logicielNom)
                        <option value="{{ $logicielId }}" @selected((string) ($champs['client_logiciel_id'] ?? '') === (string) $logicielId)>{{ $logicielNom }}</option>
                    @endforeach
                </select>
            </div>
            @error('client_logiciel_id')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
            <div class="form-text">Renseigné lorsque le sujet est « Logiciel ».</div>
        </div>
    </div><!-- .col-* -->
    <div class="{{ $colonne }}">
        <div class="mb-3">
            <label for="{{ $prefixe }}-site" class="form-label">Site d’intervention</label>
            <div wire:ignore wire:key="liste-site_id-{{ $cle }}" x-data x-init="{{ $liste('site_id') }}">
                <select id="{{ $prefixe }}-site" class="form-select" x-ref="liste" data-virtual-select="off">
                    <option value="">—</option>
                    @foreach ($sites as $siteId => $siteNom)
                        <option value="{{ $siteId }}" @selected((string) ($champs['site_id'] ?? '') === (string) $siteId)>{{ $siteNom }}</option>
                    @endforeach
                </select>
            </div>
            @error('site_id')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div><!-- .col-* -->
</div><!-- .row -->

<div class="mb-3">
    <label for="{{ $prefixe }}-texte" class="form-label">Compte-rendu</label>
    <textarea id="{{ $prefixe }}-texte" rows="8" wire:model="champs.compte_rendu"
        class="form-control @error('compte_rendu') is-invalid @enderror"></textarea>
    @error('compte_rendu')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="row">
    <div class="col-md-6">
        <div class="mb-3">
            <label for="{{ $prefixe }}-pieces" class="form-label">Pièces de vente</label>
            <input type="text" id="{{ $prefixe }}-pieces" maxlength="250" wire:model="champs.pieces_vendues"
                class="form-control @error('pieces_vendues') is-invalid @enderror" />
            @error('pieces_vendues')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div><!-- .col-* -->
    <div class="col-md-6">
        <div class="mb-3">
            <label for="{{ $prefixe }}-trajet" class="form-label">Temps de trajet (minutes)</label>
            <input type="number" id="{{ $prefixe }}-trajet" min="0" step="1" wire:model="champs.duree_trajet_minutes"
                class="form-control @error('duree_trajet_minutes') is-invalid @enderror" />
            @error('duree_trajet_minutes')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text">Saisi une seule fois pour l’intervention, il s’ajoute aux temps de chaque intervenant.</div>
        </div>
    </div><!-- .col-* -->
</div><!-- .row -->

<div class="mb-3">
    <label for="{{ $prefixe }}-commentaire" class="form-label">
        Commentaire interne AXN
        <i class="fa-light fa-eye-slash text-body-secondary" title="Jamais affiché au client"></i>
    </label>
    <textarea id="{{ $prefixe }}-commentaire" rows="3" wire:model="champs.commentaire_interne"
        class="form-control @error('commentaire_interne') is-invalid @enderror"></textarea>
    @error('commentaire_interne')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<h3 class="h6 text-body-secondary mt-4 mb-3">Contrat de maintenance</h3>

<div class="row">
    <div class="col-md-6">
        <div class="mb-3">
            <label for="{{ $prefixe }}-contrat" class="form-label">N° de contrat (identifiant)</label>
            <input type="number" id="{{ $prefixe }}-contrat" min="1" step="1" wire:model="champs.contrat_maintenance_id"
                class="form-control @error('contrat_maintenance_id') is-invalid @enderror" />
            @error('contrat_maintenance_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text">
                Saisie temporaire : la liste des contrats et le contrôle de période arriveront avec la
                migration du domaine « Contrats de maintenance ».
            </div>
        </div>
    </div><!-- .col-* -->
    <div class="col-md-6">
        <div class="mb-3">
            <label class="form-label d-block">Décompte</label>
            <div class="form-check form-switch">
                <input type="checkbox" id="{{ $prefixe }}-hors-decompte" class="form-check-input"
                    wire:model="champs.hors_decompte_contrat_maintenance" />
                <label for="{{ $prefixe }}-hors-decompte" class="form-check-label">Hors décompte du contrat</label>
            </div>
        </div>
    </div><!-- .col-* -->
</div><!-- .row -->
