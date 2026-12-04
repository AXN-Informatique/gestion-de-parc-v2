{{--
    Modale de modification d'une procédure (App\Livewire\ModificationProcedureModal),
    ouverte par l'événement `modifier-procedure` (détail : id) : la procédure est
    chargée avant l'affichage. Coquille Alpine commune :
    components/modale-livewire.blade.php. Les fichiers joints s'enregistrent par
    leurs propres boutons (pas de formulaire imbriqué) ; la liste est rechargée
    à la fermeture si l'un d'eux a changé.
--}}
@php
    $champ = fn (string $nom, string $classe = 'form-control'): string => $classe.($errors->has($nom) ? ' is-invalid' : '');
@endphp
<x-modale-livewire id="modification-procedure" evenement="ouvrir-modification-procedure" icone="file-lines"
    taille="modal-xl" action="enregistrer" titre="Modifier une procédure"
    x-on:modifier-procedure.window="$wire.ouvrir($event.detail.id).then(() => ouvert = true)"
    x-init="$watch('ouvert', (valeur) => { if (! valeur && $wire.modifie) { window.location.reload(); } })"
    x-on:procedure-toast.window="Swal.mixin({ toast: true, position: 'top', width: '35em', timer: 3000, timerProgressBar: true, showConfirmButton: false, showCloseButton: true, buttonsStyling: false,
        customClass: { closeButton: 'align-self-start', timerProgressBar: 'bg-success', htmlContainer: 'text-success' } })
        .fire({ icon: 'success', text: $event.detail.message })">

    @if ($procedure)
        <div class="row">
            <div class="col-md-8">
                <div class="mb-3">
                    <label for="modification-procedure-titre" class="form-label">Titre <x-required-field-marker /></label>
                    <input type="text" id="modification-procedure-titre" maxlength="250" required
                        wire:model="titre" class="{{ $champ('titre') }}" />
                    @error('titre')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label class="form-label d-block">Publication</label>
                    <div class="form-check form-switch">
                        <input type="checkbox" id="modification-procedure-visible-client"
                            wire:model="visibleClient" class="form-check-input" />
                        <label for="modification-procedure-visible-client" class="form-check-label">Visible par le client</label>
                    </div>
                    <div class="form-text">
                        Sans effet tant que l’accès extranet client n’est pas rétabli.
                    </div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="mb-3">
            <label for="modification-procedure-description" class="form-label">
                Description <i class="fa-light fa-shield-halved text-body-secondary" title="Donnée chiffrée en base"></i>
            </label>
            <textarea id="modification-procedure-description" rows="12" wire:model="description"
                class="{{ $champ('description') }}"></textarea>
            @error('description')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text">
                Contenu de la procédure, chiffré en base de données.
                Créée le {{ $procedure->date_creation?->format('d/m/Y') ?: '—' }}
                · dernière révision le {{ $procedure->date_revision?->format('d/m/Y') ?: '—' }}
                (mise à jour à chaque enregistrement).
            </div>
        </div>

        <h3 class="h6 text-body-secondary mt-4 mb-3">
            <i class="fa-light fa-paperclip" aria-hidden="true"></i> Fichiers joints
            <span class="badge text-bg-secondary">{{ $fichiers->count() }}</span>
        </h3>

        <div class="table-responsive">
            <table class="table table-hover table-sm bg-white border">
                <thead>
                    <tr class="text-nowrap">
                        <th scope="col">Titre</th>
                        <th scope="col">Fichier</th>
                        <th scope="col">Taille</th>
                        <th scope="col">Ajouté le</th>
                        <th scope="col">Révisé le</th>
                        <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="align-middle">
                    @forelse ($fichiers as $fichierJoint)
                        <tr wire:key="fichier-{{ $fichierJoint->id }}" @class(['table-active' => $fichierCibleId === $fichierJoint->id])>
                            <td>{{ $fichierJoint->getCustomProperty('titre') ?: '—' }}</td>
                            <td>
                                <a href="{{ route('admin.clients.procedures.fichiers.download', [$client, $procedure, $fichierJoint]) }}">
                                    {{ $fichierJoint->file_name }}
                                </a>
                            </td>
                            <td class="text-nowrap">{{ $fichierJoint->human_readable_size }}</td>
                            <td class="text-nowrap">{{ $fichierJoint->created_at?->format('d/m/Y') ?: '—' }}</td>
                            <td class="text-nowrap">
                                {{ $fichierJoint->getCustomProperty('date_revision')
                                    ? \Illuminate\Support\Carbon::parse($fichierJoint->getCustomProperty('date_revision'))->format('d/m/Y')
                                    : '—' }}
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-secondary" title="Modifier"
                                        wire:click="modifierFichier({{ $fichierJoint->id }})">
                                        <i class="fa-light fa-pen" aria-hidden="true"></i>
                                        <span class="visually-hidden">Modifier</span>
                                    </button>
                                    <button type="button" class="btn btn-outline-danger" title="Supprimer ce fichier joint"
                                        wire:click="supprimerFichier({{ $fichierJoint->id }})"
                                        wire:confirm="Ce fichier joint sera définitivement supprimé.">
                                        <i class="fa-light fa-trash-can" aria-hidden="true"></i>
                                        <span class="visually-hidden">Supprimer</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-body-secondary">
                                Aucun fichier joint à cette procédure.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div><!-- .table-responsive -->

        <div class="border rounded p-3 bg-body-tertiary">
            <h4 class="h6">{{ $fichierCibleId ? 'Modifier le fichier' : 'Ajouter un fichier' }}</h4>
            <div class="row align-items-end">
                <div class="col-md-5">
                    <label for="modification-procedure-fichier-titre" class="form-label">Titre <x-required-field-marker /></label>
                    <input type="text" id="modification-procedure-fichier-titre" maxlength="250" required
                        wire:model="fichierTitre" x-on:keydown.enter.prevent="$wire.enregistrerFichier()"
                        class="{{ $champ('fichierTitre') }}" />
                    @error('fichierTitre')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div><!-- .col-* -->
                <div class="col-md-4">
                    <label for="modification-procedure-fichier" class="form-label">
                        {{ $fichierCibleId ? 'Remplacer le fichier' : 'Fichier' }}
                        @unless ($fichierCibleId)
                            <x-required-field-marker />
                        @endunless
                    </label>
                    <input type="file" id="modification-procedure-fichier" wire:model="fichier"
                        wire:key="fichier-{{ $version }}" class="{{ $champ('fichier') }}" />
                    @error('fichier')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div><!-- .col-* -->
                <div class="col-md-3">
                    <div class="btn-group w-100" role="group">
                        <button type="button" class="btn btn-outline-primary" wire:click="enregistrerFichier"
                            wire:loading.attr="disabled" wire:target="enregistrerFichier,fichier">
                            <i class="fa-light fa-{{ $fichierCibleId ? 'floppy-disk' : 'plus' }}" aria-hidden="true"></i>
                            {{ $fichierCibleId ? 'Enregistrer' : 'Ajouter' }}
                        </button>
                        @if ($fichierCibleId)
                            <button type="button" class="btn btn-outline-secondary" wire:click="revenirAjoutFichier" title="Annuler">
                                <i class="fa-light fa-xmark" aria-hidden="true"></i>
                                <span class="visually-hidden">Annuler</span>
                            </button>
                        @endif
                    </div>
                </div><!-- .col-* -->
            </div><!-- .row -->
            <div class="form-text">20 Mo maximum, tous formats sauf pages web, SVG et scripts serveur.</div>
        </div>
    @endif
</x-modale-livewire>
