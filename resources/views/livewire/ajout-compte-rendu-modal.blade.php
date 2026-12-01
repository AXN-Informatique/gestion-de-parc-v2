{{--
    Modale d'ajout d'un compte-rendu d'intervention, ouverte par l'événement
    `ouvrir-ajout-compte-rendu`. Coquille Alpine commune :
    components/modale-livewire.blade.php. Champs et libellés de l'ancien écran
    d'ajout ; les listes sont des Virtual Select reliés à Livewire
    (virtualSelect.lier, conteneurs wire:ignore).
--}}
@php
    $liste = fn (string $champ): string => "window.virtualSelect.lier(\$refs.liste, \$wire, 'champs.{$champ}')";
@endphp
<x-modale-livewire id="ajout-compte-rendu" evenement="ouvrir-ajout-compte-rendu" icone="screwdriver-wrench"
    action="enregistrer" :titre="'Ajouter un compte-rendu — demande n° '.$demande->numero_ticket_client">

    <h3 class="h6 text-body-secondary mb-3">Compte-rendu</h3>

    <div class="row">
        <div class="col-md-4">
            <div class="mb-3">
                <label for="ajout-cr-date" class="form-label">Date de réalisation <x-required-field-marker /></label>
                <input type="date" id="ajout-cr-date" required wire:model="champs.date_realisation"
                    class="form-control @error('date_realisation') is-invalid @enderror" />
                @error('date_realisation')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
        <div class="col-md-4">
            <div class="mb-3">
                <label for="ajout-cr-sujet" class="form-label">Sujet</label>
                <div wire:ignore x-data x-init="{{ $liste('sujet') }}">
                    <select id="ajout-cr-sujet" class="form-select" x-ref="liste" data-virtual-select="off">
                        <option value="">—</option>
                        @foreach ($sujets as $sujet)
                            <option value="{{ $sujet }}">{{ $sujet }}</option>
                        @endforeach
                    </select>
                </div>
                @error('sujet')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
        <div class="col-md-4">
            <div class="mb-3">
                <label class="form-label d-block">Nature de l’intervention</label>
                <div class="form-check form-check-inline">
                    <input type="checkbox" id="ajout-cr-installation" class="form-check-input" wire:model="champs.est_installation" />
                    <label for="ajout-cr-installation" class="form-check-label">Installation</label>
                </div>
                <div class="form-check form-check-inline">
                    <input type="checkbox" id="ajout-cr-maintenance" class="form-check-input" wire:model="champs.est_maintenance" />
                    <label for="ajout-cr-maintenance" class="form-check-label">Maintenance</label>
                </div>
                <div class="form-check form-check-inline">
                    <input type="checkbox" id="ajout-cr-formation" class="form-check-input" wire:model="champs.est_formation" />
                    <label for="ajout-cr-formation" class="form-check-label">Formation</label>
                </div>
            </div>
        </div><!-- .col-* -->
    </div><!-- .row -->

    <div class="row">
        <div class="col-md-4">
            <div class="mb-3">
                <label for="ajout-cr-objet" class="form-label">Objet de compte-rendu</label>
                <div wire:ignore x-data x-init="{{ $liste('objet_compte_rendu_id') }}">
                    <select id="ajout-cr-objet" class="form-select" x-ref="liste" data-virtual-select="off">
                        <option value="">—</option>
                        @foreach ($objetsCompteRendu as $objetId => $objetLibelle)
                            <option value="{{ $objetId }}">{{ $objetLibelle }}</option>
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
        <div class="col-md-4">
            <div class="mb-3">
                <label for="ajout-cr-logiciel" class="form-label">Logiciel concerné</label>
                <div wire:ignore x-data x-init="{{ $liste('client_logiciel_id') }}">
                    <select id="ajout-cr-logiciel" class="form-select" x-ref="liste" data-virtual-select="off">
                        <option value="">—</option>
                        @foreach ($logiciels as $logicielId => $logicielNom)
                            <option value="{{ $logicielId }}">{{ $logicielNom }}</option>
                        @endforeach
                    </select>
                </div>
                @error('client_logiciel_id')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
                <div class="form-text">Renseigné lorsque le sujet est « Logiciel ».</div>
            </div>
        </div><!-- .col-* -->
        <div class="col-md-4">
            <div class="mb-3">
                <label for="ajout-cr-site" class="form-label">Site d’intervention</label>
                <div wire:ignore x-data x-init="{{ $liste('site_id') }}">
                    <select id="ajout-cr-site" class="form-select" x-ref="liste" data-virtual-select="off">
                        <option value="">—</option>
                        @foreach ($sites as $siteId => $siteNom)
                            <option value="{{ $siteId }}">{{ $siteNom }}</option>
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
        <label for="ajout-cr-texte" class="form-label">Compte-rendu</label>
        <textarea id="ajout-cr-texte" rows="8" wire:model="champs.compte_rendu"
            class="form-control @error('compte_rendu') is-invalid @enderror"></textarea>
        @error('compte_rendu')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="ajout-cr-pieces" class="form-label">Pièces de vente</label>
                <input type="text" id="ajout-cr-pieces" maxlength="250" wire:model="champs.pieces_vendues"
                    class="form-control @error('pieces_vendues') is-invalid @enderror" />
                @error('pieces_vendues')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
        <div class="col-md-6">
            <div class="mb-3">
                <label for="ajout-cr-trajet" class="form-label">Temps de trajet (minutes)</label>
                <input type="number" id="ajout-cr-trajet" min="0" step="1" wire:model="champs.duree_trajet_minutes"
                    class="form-control @error('duree_trajet_minutes') is-invalid @enderror" />
                @error('duree_trajet_minutes')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">Saisi une seule fois pour l’intervention, il s’ajoute aux temps de chaque intervenant.</div>
            </div>
        </div><!-- .col-* -->
    </div><!-- .row -->

    <div class="mb-3">
        <label for="ajout-cr-commentaire" class="form-label">
            Commentaire interne AXN
            <i class="fa-light fa-eye-slash text-body-secondary" title="Jamais affiché au client"></i>
        </label>
        <textarea id="ajout-cr-commentaire" rows="3" wire:model="champs.commentaire_interne"
            class="form-control @error('commentaire_interne') is-invalid @enderror"></textarea>
        @error('commentaire_interne')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <h3 class="h6 text-body-secondary mt-4 mb-3">Contrat de maintenance</h3>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="ajout-cr-contrat" class="form-label">N° de contrat (identifiant)</label>
                <input type="number" id="ajout-cr-contrat" min="1" step="1" wire:model="champs.contrat_maintenance_id"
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
                    <input type="checkbox" id="ajout-cr-hors-decompte" class="form-check-input"
                        wire:model="champs.hors_decompte_contrat_maintenance" />
                    <label for="ajout-cr-hors-decompte" class="form-check-label">Hors décompte du contrat</label>
                </div>
            </div>
        </div><!-- .col-* -->
    </div><!-- .row -->

    <div class="alert alert-info mb-0">
        <i class="fa-light fa-circle-info" aria-hidden="true"></i>
        Intervenants et fichiers joints se saisissent sur la fiche du compte-rendu, ouverte après l’enregistrement.
    </div>
</x-modale-livewire>
