{{--
    Modale « Nouvelle demande d'intervention »
    (App\Livewire\AjoutDemandeInterventionModal), ouverte par l'événement
    `ouvrir-ajout-demande`. Coquille commune : components/modale-livewire.
    Champs et libellés de l'écran de modification
    (admin/clients/demandes-interventions/partials/form.blade.php), sans le bloc
    « Validation client », sans objet pour une demande neuve.

    Matériel concerné : une liste d'éléments par famille, une seule visible
    (Alpine, `type`) ; changer de famille vide l'élément choisi.
--}}
@php
    $classe = fn (string $nom, string $base = 'form-control'): string => $base.($errors->has($nom) ? ' is-invalid' : '');
@endphp
<x-modale-livewire id="ajout-demande" evenement="ouvrir-ajout-demande" icone="headset" taille="modal-xl"
    action="enregistrer" titre="Nouvelle demande d’intervention" libelle-bouton="Créer la demande">

    <p class="text-body-secondary small mb-3">
        {{ $client->raison_sociale }} · le n° de ticket est attribué à l’enregistrement ; comptes-rendus et
        fichiers joints s’ajoutent ensuite depuis la fiche de la demande.
    </p>

    <h3 class="h6 text-body-secondary mb-3">Identification</h3>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="ajout-demande-titre" class="form-label">Titre</label>
                <input type="text" id="ajout-demande-titre" maxlength="205"
                    wire:model="champs.titre" class="{{ $classe('titre') }}" />
                @error('titre')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
        <div class="col-md-2">
            <div class="mb-3">
                <label for="ajout-demande-date" class="form-label">Date de demande <x-required-field-marker /></label>
                <input type="date" id="ajout-demande-date" required
                    wire:model="champs.date_demande" class="{{ $classe('date_demande') }}" />
                @error('date_demande')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
        <div class="col-md-2">
            <div class="mb-3">
                <label for="ajout-demande-objet" class="form-label">Niveau du problème</label>
                <x-liste-livewire model="champs.objet" id="ajout-demande-objet">
                    <option value="">—</option>
                    @foreach ($niveaux as $niveau)
                        <option value="{{ $niveau }}" @selected($champs['objet'] === $niveau)>{{ $niveau }}</option>
                    @endforeach
                </x-liste-livewire>
                @error('objet')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
        <div class="col-md-2">
            <div class="mb-3">
                <label for="ajout-demande-etat" class="form-label">État</label>
                <x-liste-livewire model="champs.etat_id" id="ajout-demande-etat">
                    <option value="">—</option>
                    @foreach ($etats as $etatId => $etatLibelle)
                        <option value="{{ $etatId }}">{{ $etatLibelle }}</option>
                    @endforeach
                </x-liste-livewire>
                @error('etat_id')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
    </div><!-- .row -->

    <h3 class="h6 text-body-secondary mt-3 mb-3">Matériel et lieu</h3>

    <div class="row" x-data="{ type: '' }">
        <div class="col-md-4">
            <div class="mb-3">
                <label for="ajout-demande-type" class="form-label">Matériel concerné</label>
                <x-liste-livewire model="champs.elementable_type" id="ajout-demande-type"
                    x-on:change="type = $event.target.value;
                        $el.closest('.row').querySelectorAll('[data-ajout-demande-element]').forEach((element) => element.tomselect?.setValue('', true));
                        $wire.set('champs.elementable_id', '', false)">
                    <option value="">Parc général (aucun matériel précis)</option>
                    @foreach ($elements as $type => $element)
                        <option value="{{ $type }}">{{ $element['libelle'] }}</option>
                    @endforeach
                </x-liste-livewire>
                @error('elementable_type')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
        <div class="col-md-8">
            <div class="mb-3">
                <label class="form-label">Élément</label>
                @foreach ($elements as $type => $element)
                    <div x-show="type === @js($type)" style="display: none;">
                        <x-liste-livewire model="champs.elementable_id" data-ajout-demande-element
                            aria-label="{{ $element['libelle'] }} concerné">
                            <option value="">—</option>
                            @foreach ($element['options'] as $elementId => $elementLibelle)
                                <option value="{{ $elementId }}">{{ $elementLibelle }}</option>
                            @endforeach
                        </x-liste-livewire>
                    </div>
                @endforeach
                <div class="form-text mt-2" x-show="type === ''">La demande porte sur le parc en général.</div>
                @error('elementable_id')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
    </div><!-- .row -->

    <div class="row">
        <div class="col-md-4">
            <div class="mb-3">
                <label for="ajout-demande-lieu" class="form-label">Lieu d’intervention</label>
                <input type="text" id="ajout-demande-lieu" maxlength="250"
                    wire:model="champs.lieu_intervention" class="{{ $classe('lieu_intervention') }}" />
                @error('lieu_intervention')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
        <div class="col-md-4">
            <div class="mb-3">
                <label for="ajout-demande-site" class="form-label">Site géographique</label>
                <input type="text" id="ajout-demande-site" maxlength="250"
                    wire:model="champs.site_geographique" class="{{ $classe('site_geographique') }}" />
                @error('site_geographique')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
        <div class="col-md-4">
            <div class="mb-3">
                <label for="ajout-demande-affaire" class="form-label">N° d’affaire</label>
                <input type="text" id="ajout-demande-affaire" maxlength="100"
                    wire:model="champs.numero_affaire" class="{{ $classe('numero_affaire') }}" />
                @error('numero_affaire')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
    </div><!-- .row -->

    <h3 class="h6 text-body-secondary mt-3 mb-3">Demandeur</h3>

    <div class="row">
        <div class="col-md-4">
            <div class="mb-3">
                <label for="ajout-demande-demandeur" class="form-label">Demandeur</label>
                <input type="text" id="ajout-demande-demandeur" maxlength="50"
                    wire:model="champs.nom_demandeur" class="{{ $classe('nom_demandeur') }}" />
                @error('nom_demandeur')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
        <div class="col-md-4">
            <div class="mb-3">
                <label for="ajout-demande-demandeur-axn" class="form-label">Demandeur AXN</label>
                <input type="text" id="ajout-demande-demandeur-axn" maxlength="250"
                    wire:model="champs.demandeur_axn" class="{{ $classe('demandeur_axn') }}" />
                @error('demandeur_axn')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
        <div class="col-md-4">
            <div class="mb-3">
                <label for="ajout-demande-service" class="form-label">Service</label>
                <x-liste-livewire model="champs.service_id" id="ajout-demande-service">
                    <option value="">—</option>
                    @foreach ($services as $serviceId => $serviceNom)
                        <option value="{{ $serviceId }}">{{ $serviceNom }}</option>
                    @endforeach
                </x-liste-livewire>
                @error('service_id')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
        </div><!-- .col-* -->
    </div><!-- .row -->

    <div class="mb-0">
        <label for="ajout-demande-description" class="form-label h6 text-body-secondary mt-2">Description</label>
        <textarea id="ajout-demande-description" rows="6" wire:model="champs.description"
            class="{{ $classe('description') }}"></textarea>
        @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</x-modale-livewire>
