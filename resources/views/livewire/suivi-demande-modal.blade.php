{{--
    Espace de travail « Suivi » d'une demande (App\Livewire\SuiviDemandeModal) :
    modale XL ouverte par l'événement `ouvrir-suivi` (détail : onglet, ajout).

    Alpine porte ce qui n'a pas besoin du serveur : ouverture/fermeture (Échap,
    croix, clic hors de la boîte), élément déplié de l'accordéon (un seul à la
    fois), filtre de la liste, confirmation de suppression, vue liste/volet sur
    mobile. La visibilité passe par x-bind:style, que le morphing Livewire ne
    réinitialise pas (cf. components/modale-livewire.blade.php). Styles :
    horizon/components/_suivi.scss.
--}}
@php
    $estCr = $onglet === \App\Livewire\SuiviDemandeModal::ONGLET_COMPTES_RENDUS;
    $enModification = $mode === 'modification' && $cible !== null;
@endphp
<div x-data="{
        ouvert: false,
        deplie: null,
        filtre: '',
        vue: 'liste',
        suppression: null,
        basculer(cle) { this.deplie = this.deplie === cle ? null : cle; this.suppression = null; },
        visible(texte) { return this.filtre === '' || texte.includes(this.filtre.toLowerCase()); },
        fermer() { this.ouvert = false; if ($wire.modifie) { window.location.reload(); } },
        toast(message) {
            Swal.mixin({ toast: true, position: 'top', width: '35em', timer: 3000, timerProgressBar: true, showConfirmButton: false, showCloseButton: true, buttonsStyling: false,
                customClass: { closeButton: 'align-self-start', timerProgressBar: 'bg-success', htmlContainer: 'text-success' } })
                .fire({ icon: 'success', text: message });
        },
    }"
    x-on:ouvrir-suivi.window="
        ouvert = true;
        filtre = '';
        vue = $event.detail?.ajout ? 'volet' : 'liste';
        $wire.ouvrir($event.detail?.onglet ?? '{{ \App\Livewire\SuiviDemandeModal::ONGLET_COMPTES_RENDUS }}');
    "
    x-on:suivi-toast.window="toast($event.detail.message); if ($event.detail.element) { deplie = $event.detail.element; vue = 'liste'; }"
    x-on:keydown.escape.window="if (ouvert) fermer()">

    <div class="modal-backdrop fade show" style="display: none;"
        x-bind:style="ouvert ? 'display: block;' : 'display: none;'"></div>

    <div class="modal suivi-modale" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="suivi-titre"
        style="display: none;" x-bind:style="ouvert ? 'display: block;' : 'display: none;'"
        x-on:click.self="fermer()">
        <div class="modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-lg-down" x-show="ouvert" x-transition
            x-trap.noscroll="ouvert">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="me-auto">
                        <h2 class="modal-title h5" id="suivi-titre">
                            <i class="fa-light fa-list-check" aria-hidden="true"></i>
                            Suivi — demande n° {{ $demande->numero_ticket_client }}
                        </h2>
                        <span class="card-meta">
                            {{ $interventions->count() }} {{ $interventions->count() > 1 ? 'comptes-rendus' : 'compte-rendu' }}
                            · {{ $fichiers->count() }} {{ \Illuminate\Support\Str::plural('fichier', $fichiers->count()) }}
                            · {{ duree_heures_minutes($tempsTotal) }}
                        </span>
                    </div>
                    <button type="button" class="btn-close" aria-label="Fermer" x-on:click="fermer()"></button>
                </div>

                <div class="modal-body" x-bind:data-vue="vue">
                    {{-- Colonne gauche : liste --}}
                    <section class="suivi-liste" aria-label="Éléments de suivi">
                        <div class="suivi-liste__barre">
                            <div class="nav suivi-onglets" role="tablist" aria-label="Type d’élément">
                                <button type="button" class="nav-link" role="tab" aria-controls="suivi-panneau"
                                    aria-selected="{{ $estCr ? 'true' : 'false' }}"
                                    wire:click="choisirOnglet('{{ \App\Livewire\SuiviDemandeModal::ONGLET_COMPTES_RENDUS }}')"
                                    x-on:click="filtre = ''; deplie = null">
                                    <i class="fa-light fa-screwdriver-wrench" aria-hidden="true"></i> Comptes-rendus
                                    <span class="compte">{{ $interventions->count() }}</span>
                                </button>
                                <button type="button" class="nav-link" role="tab" aria-controls="suivi-panneau"
                                    aria-selected="{{ $estCr ? 'false' : 'true' }}"
                                    wire:click="choisirOnglet('{{ \App\Livewire\SuiviDemandeModal::ONGLET_FICHIERS }}')"
                                    x-on:click="filtre = ''; deplie = null">
                                    <i class="fa-light fa-paperclip" aria-hidden="true"></i> Fichiers
                                    <span class="compte">{{ $fichiers->count() }}</span>
                                </button>
                            </div>
                            <div class="suivi-liste__outils">
                                <label for="suivi-filtre" class="visually-hidden">Filtrer la liste</label>
                                <input type="search" id="suivi-filtre" class="form-control form-control-sm" autocomplete="off"
                                    placeholder="{{ $estCr ? 'Filtrer les comptes-rendus…' : 'Filtrer les fichiers…' }}"
                                    x-model.debounce.150ms="filtre" />
                                <button type="button" class="btn btn-sm btn-primary suivi-seulement-mobile"
                                    wire:click="revenirAjout" x-on:click="vue = 'volet'">
                                    <i class="fa-light fa-plus" aria-hidden="true"></i> Ajouter
                                </button>
                            </div>
                        </div>

                        <div class="suivi-liste__defile" id="suivi-panneau" role="tabpanel">
                            @if ($estCr)
                                @if ($interventions->isEmpty())
                                    <div class="suivi-vide">
                                        <i class="fa-light fa-screwdriver-wrench" aria-hidden="true"></i>
                                        <strong>Aucun compte-rendu pour cette demande</strong>
                                        Le formulaire à droite permet d’ajouter le premier.
                                    </div>
                                @else
                                    <ul class="suivi-items">
                                        @foreach ($interventions as $compteRendu)
                                            @php
                                                $cle = 'cr-'.$compteRendu->id;
                                                $intervenantsNoms = $compteRendu->intervenants->map(fn ($ligne) => $ligne->intervenant?->name ?: 'Intervenant non repris')->implode(', ');
                                                $nature = collect(['Installation' => $compteRendu->est_installation, 'Maintenance' => $compteRendu->est_maintenance, 'Formation' => $compteRendu->est_formation])->filter()->keys()->implode(', ');
                                                $texteFiltre = mb_strtolower(implode(' ', [$compteRendu->numero_sequence, $compteRendu->date_realisation?->format('d/m/Y'), $compteRendu->sujet, $intervenantsNoms, $compteRendu->compte_rendu]));
                                            @endphp
                                            <li wire:key="{{ $cle }}" class="suivi-item {{ $enModification && $estCr && $cible->id === $compteRendu->id ? 'is-modification' : '' }}"
                                                x-bind:class="{ 'is-ouvert': deplie === '{{ $cle }}' }"
                                                x-show="visible(@js($texteFiltre))">
                                                <h3 class="suivi-item__tete">
                                                    <button type="button" class="suivi-item__bascule" x-on:click="basculer('{{ $cle }}')"
                                                        x-bind:aria-expanded="deplie === '{{ $cle }}'">
                                                        <span class="suivi-item__num">n° {{ $compteRendu->numero_sequence }}</span>
                                                        <span class="suivi-item__ligne1">
                                                            <strong class="suivi-item__date">{{ $compteRendu->date_realisation?->format('d/m/Y') ?: '—' }}</strong>
                                                            <span>{{ $compteRendu->sujet ?: 'Sans sujet' }}@if ($intervenantsNoms !== '') · {{ $intervenantsNoms }}@endif</span>
                                                            @if ($enModification && $estCr && $cible->id === $compteRendu->id)
                                                                <span class="suivi-item__etiquette">En modification</span>
                                                            @endif
                                                        </span>
                                                        <span class="suivi-item__extrait">{{ \Illuminate\Support\Str::limit((string) $compteRendu->compte_rendu, 160) ?: '—' }}</span>
                                                        <span class="suivi-item__temps">{{ duree_heures_minutes($compteRendu->dureeTotaleMinutes()) }}</span>
                                                        <i class="fa-light fa-chevron-down suivi-item__chevron" aria-hidden="true"></i>
                                                    </button>
                                                </h3>
                                                <div class="suivi-item__corps" x-show="deplie === '{{ $cle }}'" x-collapse>
                                                    @if ($compteRendu->compte_rendu)
                                                        <p class="suivi-item__texte">{{ $compteRendu->compte_rendu }}</p>
                                                    @endif
                                                    <dl class="suivi-item__infos">
                                                        <div><dt>Intervenant(s)</dt><dd>{{ $intervenantsNoms ?: '—' }}</dd></div>
                                                        <div><dt>Temps</dt><dd>{{ duree_heures_minutes($compteRendu->dureeTotaleMinutes()) }}, dont {{ duree_heures_minutes((int) $compteRendu->duree_trajet_minutes) }} de trajet</dd></div>
                                                        @if ($nature !== '')
                                                            <div><dt>Nature</dt><dd>{{ $nature }}</dd></div>
                                                        @endif
                                                        @if ($compteRendu->clientLogiciel?->logiciel)
                                                            <div><dt>Logiciel</dt><dd>{{ $compteRendu->clientLogiciel->logiciel->nom }}</dd></div>
                                                        @endif
                                                        @if ($compteRendu->site)
                                                            <div><dt>Site</dt><dd>{{ $compteRendu->site->nom }}</dd></div>
                                                        @endif
                                                        @if ($compteRendu->objetCompteRendu)
                                                            <div><dt>Objet</dt><dd>{{ $compteRendu->objetCompteRendu->libelle }}</dd></div>
                                                        @endif
                                                        @if ($compteRendu->pieces_vendues)
                                                            <div><dt>Pièces de vente</dt><dd>{{ $compteRendu->pieces_vendues }}</dd></div>
                                                        @endif
                                                        @if ($compteRendu->commentaire_interne)
                                                            <div><dt><i class="fa-light fa-eye-slash" aria-hidden="true"></i> Commentaire interne AXN</dt><dd>{{ $compteRendu->commentaire_interne }}</dd></div>
                                                        @endif
                                                    </dl>
                                                    <div class="suivi-item__actions">
                                                        <button type="button" class="btn btn-sm btn-outline-primary"
                                                            wire:click="modifierCompteRendu({{ $compteRendu->id }})" x-on:click="vue = 'volet'">
                                                            <i class="fa-light fa-pen" aria-hidden="true"></i> Modifier
                                                        </button>
                                                        <a href="{{ route('admin.clients.demandes-interventions.interventions.edit', [$client, $demande, $compteRendu]) }}"
                                                            class="btn btn-sm btn-outline-secondary">
                                                            <i class="fa-light fa-users" aria-hidden="true"></i> Intervenants et temps
                                                        </a>
                                                        <a href="{{ route('admin.clients.demandes-interventions.interventions.fiche.pdf', [$client, $demande, $compteRendu]) }}"
                                                            target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">
                                                            <i class="fa-light fa-file-pdf" aria-hidden="true"></i> PDF
                                                        </a>
                                                    </div>
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            @else
                                @if ($fichiers->isEmpty())
                                    <div class="suivi-vide">
                                        <i class="fa-light fa-paperclip" aria-hidden="true"></i>
                                        <strong>Aucun fichier joint à cette demande</strong>
                                        Le formulaire à droite permet d’en joindre un.
                                    </div>
                                @else
                                    <ul class="suivi-items">
                                        @foreach ($fichiers as $fichier)
                                            @php
                                                $cle = 'fi-'.$fichier->id;
                                                $titre = (string) $fichier->getCustomProperty('titre');
                                                $revision = $fichier->getCustomProperty('date_revision');
                                                $texteFiltre = mb_strtolower($titre.' '.$fichier->file_name);
                                                $enCours = $enModification && ! $estCr && $cible->id === $fichier->id;
                                            @endphp
                                            <li wire:key="{{ $cle }}" class="suivi-item {{ $enCours ? 'is-modification' : '' }}"
                                                x-bind:class="{ 'is-ouvert': deplie === '{{ $cle }}' }"
                                                x-show="visible(@js($texteFiltre))">
                                                <h3 class="suivi-item__tete">
                                                    <button type="button" class="suivi-item__bascule" x-on:click="basculer('{{ $cle }}')"
                                                        x-bind:aria-expanded="deplie === '{{ $cle }}'">
                                                        <span class="suivi-item__icone"><i class="fa-light {{ mime_type_to_fa7_class((string) $fichier->mime_type) }}" aria-hidden="true"></i></span>
                                                        <span class="suivi-item__ligne1">
                                                            <strong>{{ $titre ?: $fichier->file_name }}</strong>
                                                            @if ($enCours)
                                                                <span class="suivi-item__etiquette">En modification</span>
                                                            @endif
                                                        </span>
                                                        <span class="suivi-item__extrait">{{ $fichier->file_name }} · ajouté le {{ $fichier->created_at?->format('d/m/Y') }}</span>
                                                        <span class="suivi-item__temps">{{ $fichier->human_readable_size }}</span>
                                                        <i class="fa-light fa-chevron-down suivi-item__chevron" aria-hidden="true"></i>
                                                    </button>
                                                </h3>
                                                <div class="suivi-item__corps" x-show="deplie === '{{ $cle }}'" x-collapse>
                                                    <dl class="suivi-item__infos">
                                                        <div><dt>Fichier</dt><dd>{{ $fichier->file_name }}</dd></div>
                                                        <div><dt>Taille</dt><dd>{{ $fichier->human_readable_size }}</dd></div>
                                                        <div><dt>Ajouté le</dt><dd>{{ $fichier->created_at?->format('d/m/Y') }}</dd></div>
                                                        <div><dt>Révisé le</dt><dd>{{ $revision ? \Illuminate\Support\Carbon::parse($revision)->format('d/m/Y') : '—' }}</dd></div>
                                                    </dl>
                                                    <div class="suivi-item__actions">
                                                        <a href="{{ route('admin.clients.demandes-interventions.fichiers.download', [$client, $demande, $fichier]) }}"
                                                            class="btn btn-sm btn-outline-secondary">
                                                            <i class="fa-light fa-download" aria-hidden="true"></i> Télécharger
                                                        </a>
                                                        <button type="button" class="btn btn-sm btn-outline-primary"
                                                            wire:click="modifierFichier({{ $fichier->id }})" x-on:click="vue = 'volet'">
                                                            <i class="fa-light fa-pen" aria-hidden="true"></i> Modifier
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-outline-danger" x-show="suppression !== {{ $fichier->id }}"
                                                            x-on:click="suppression = {{ $fichier->id }}">
                                                            <i class="fa-light fa-trash" aria-hidden="true"></i> Supprimer
                                                        </button>
                                                        <div class="suivi-confirmation" x-show="suppression === {{ $fichier->id }}" role="alert">
                                                            <span>Supprimer définitivement « {{ $titre ?: $fichier->file_name }} » ?</span>
                                                            <button type="button" class="btn btn-sm btn-danger" wire:click="supprimerFichier({{ $fichier->id }})"
                                                                x-on:click="suppression = null; deplie = null">Supprimer</button>
                                                            <button type="button" class="btn btn-sm btn-outline-secondary" x-on:click="suppression = null">Annuler</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            @endif
                        </div>
                    </section>

                    {{-- Colonne droite : volet ajout / modification --}}
                    <section class="suivi-volet" data-mode="{{ $enModification ? 'modification' : 'ajout' }}" aria-labelledby="suivi-volet-titre">
                        <div class="suivi-volet__tete">
                            <button type="button" class="btn btn-sm btn-outline-secondary suivi-seulement-mobile" aria-label="Retour à la liste"
                                x-on:click="vue = 'liste'">
                                <i class="fa-light fa-arrow-left" aria-hidden="true"></i>
                            </button>
                            <span class="suivi-volet__pastille" aria-hidden="true">
                                <i class="fa-light fa-{{ $enModification ? 'pen' : 'plus' }}"></i>
                            </span>
                            <div class="flex-grow-1" style="min-width: 0;">
                                <h3 class="suivi-volet__titre" id="suivi-volet-titre">
                                    @if ($enModification && $estCr)
                                        Modifier le compte-rendu n° {{ $cible->numero_sequence }}
                                    @elseif ($enModification)
                                        Modifier le fichier « {{ $cible->getCustomProperty('titre') ?: $cible->file_name }} »
                                    @elseif ($estCr)
                                        Nouveau compte-rendu
                                    @else
                                        Joindre un fichier
                                    @endif
                                </h3>
                                <p class="suivi-volet__sous">
                                    @if ($enModification && $estCr)
                                        Réalisé le {{ $cible->date_realisation?->format('d/m/Y') ?: '—' }} ; les intervenants et leurs temps se modifient sur sa fiche.
                                    @elseif ($enModification)
                                        Le titre seul, ou le fichier aussi : le remplacement garde la trace de révision.
                                    @elseif ($estCr)
                                        Numéroté n° {{ (int) $interventions->max('numero_sequence') + 1 }} à l’enregistrement.
                                    @else
                                        Fichier de 20 Mo au plus.
                                    @endif
                                </p>
                            </div>
                            @if ($enModification)
                                <button type="button" class="btn btn-sm btn-outline-secondary flex-none" wire:click="revenirAjout">
                                    <i class="fa-light fa-xmark" aria-hidden="true"></i> Revenir à l’ajout
                                </button>
                            @endif
                        </div>

                        @if ($estCr)
                            <form wire:submit="enregistrerCompteRendu" novalidate>
                                <div class="suivi-volet__corps">
                                    @include('livewire.partials.champs-compte-rendu', [
                                        'cle' => $mode.'-'.$cibleId.'-'.$version,
                                        'prefixe' => 'suivi-cr',
                                        'colonne' => 'col-sm-6',
                                    ])
                                </div>
                                <div class="suivi-volet__pied">
                                    <span class="small text-body-secondary"><x-required-field-marker /> champ obligatoire</span>
                                    <div class="btn-group" role="group">
                                        @if ($enModification)
                                            <button type="button" class="btn btn-outline-secondary" wire:click="revenirAjout">Annuler</button>
                                        @endif
                                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="enregistrerCompteRendu">
                                            <span class="spinner-border spinner-border-sm" wire:loading wire:target="enregistrerCompteRendu" aria-hidden="true"></span>
                                            <i class="fa-light fa-floppy-disk" wire:loading.remove wire:target="enregistrerCompteRendu" aria-hidden="true"></i>
                                            {{ $enModification ? 'Enregistrer les modifications' : 'Ajouter le compte-rendu' }}
                                        </button>
                                    </div>
                                </div>
                            </form>
                        @else
                            <form wire:submit="enregistrerFichier" novalidate>
                                <div class="suivi-volet__corps">
                                    @if ($enModification)
                                        <div class="suivi-fichier-actuel">
                                            <i class="fa-light {{ mime_type_to_fa7_class((string) $cible->mime_type) }}" aria-hidden="true"></i>
                                            <span class="flex-grow-1">{{ $cible->file_name }} · {{ $cible->human_readable_size }}</span>
                                            <a href="{{ route('admin.clients.demandes-interventions.fichiers.download', [$client, $demande, $cible]) }}">Télécharger</a>
                                        </div>
                                    @endif
                                    <div class="mb-3">
                                        <label for="suivi-fichier-titre" class="form-label">Titre <x-required-field-marker /></label>
                                        <input type="text" id="suivi-fichier-titre" maxlength="250" required wire:model="fichierTitre"
                                            class="form-control @error('fichierTitre') is-invalid @enderror" />
                                        @error('fichierTitre')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="mb-3">
                                        <label for="suivi-fichier-fichier" class="form-label">
                                            @if ($enModification)
                                                Remplacer le fichier (facultatif)
                                            @else
                                                Fichier <x-required-field-marker />
                                            @endif
                                        </label>
                                        <input type="file" id="suivi-fichier-fichier" wire:model="fichier" wire:key="fichier-{{ $mode }}-{{ $cibleId }}-{{ $version }}"
                                            class="form-control @error('fichier') is-invalid @enderror" />
                                        @error('fichier')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <div class="form-text" wire:loading wire:target="fichier">
                                            <span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Envoi du fichier…
                                        </div>
                                    </div>
                                </div>
                                <div class="suivi-volet__pied">
                                    <span class="small text-body-secondary"><x-required-field-marker /> champ obligatoire</span>
                                    <div class="btn-group" role="group">
                                        @if ($enModification)
                                            <button type="button" class="btn btn-outline-secondary" wire:click="revenirAjout">Annuler</button>
                                        @endif
                                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="enregistrerFichier, fichier">
                                            <span class="spinner-border spinner-border-sm" wire:loading wire:target="enregistrerFichier" aria-hidden="true"></span>
                                            <i class="fa-light fa-floppy-disk" wire:loading.remove wire:target="enregistrerFichier" aria-hidden="true"></i>
                                            {{ $enModification ? 'Enregistrer les modifications' : 'Joindre le fichier' }}
                                        </button>
                                    </div>
                                </div>
                            </form>
                        @endif
                    </section>
                </div><!-- .modal-body -->
            </div><!-- .modal-content -->
        </div><!-- .modal-dialog -->
    </div><!-- .modal -->
</div>
