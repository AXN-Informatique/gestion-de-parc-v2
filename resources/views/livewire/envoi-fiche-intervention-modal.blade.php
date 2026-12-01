{{--
    Modale d'envoi de la fiche d'intervention par e-mail, ouverte par
    l'événement `ouvrir-envoi-fiche` (bouton « Envoyer par e-mail » de la fiche).
    Coquille Alpine commune : components/modale-livewire.blade.php.
--}}
<x-modale-livewire id="envoi-fiche" evenement="ouvrir-envoi-fiche" icone="envelope" action="envoyer"
    libelle-bouton="Envoyer" icone-bouton="paper-plane"
    :titre="'Envoyer la fiche n° '.$demande->numero_ticket_client.($intervention ? '-'.$intervention->numero_sequence : '').' par e-mail'">

        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <label class="form-label">Expéditeur</label>
                    <input type="text" class="form-control-plaintext"
                        value="{{ $expediteur?->name }} <{{ $expediteur?->email }}>" readonly />
                    <div class="form-text">
                        Le message part de l’adresse de l’application ; votre adresse est utilisée en
                        « répondre à ».
                    </div>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-6">
                <div class="mb-3">
                    <label class="form-label d-block">Copie</label>
                    <div class="form-check form-switch">
                        <input type="checkbox" id="envoi-fiche-copie" class="form-check-input"
                            wire:model="copieExpediteur" />
                        <label for="envoi-fiche-copie" class="form-check-label">M’envoyer une copie cachée</label>
                    </div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="envoi-fiche-utilisateurs" class="form-label">
                        Destinataires de l’annuaire du client
                    </label>
                    {{-- Virtual Select piloté par Alpine : la liste est soustraite
                         au morphing Livewire (wire:ignore) et sa valeur remonte par
                         $wire.set ; le script global l'ignore (data-virtual-select="off"). --}}
                    <div wire:ignore
                        x-data
                        x-init="window.virtualSelect.lier($refs.utilisateurs, $wire, 'destinatairesUtilisateurs', { search: true })">
                        <select id="envoi-fiche-utilisateurs" multiple class="form-select" x-ref="utilisateurs"
                            data-virtual-select="off">
                            @foreach ($destinatairesProposes as $destinataire)
                                <option value="{{ $destinataire['valeur'] }}">{{ $destinataire['libelle'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-text">
                        Utilisateurs actifs du client dont l’adresse e-mail est renseignée. Sélection
                        multiple possible.
                    </div>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="envoi-fiche-destinataires" class="form-label">Autres destinataires</label>
                    <textarea id="envoi-fiche-destinataires" rows="4"
                        class="form-control @error('destinataires') is-invalid @enderror"
                        wire:model="destinataires"></textarea>
                    @error('destinataires')
                        @foreach ($errors->get('destinataires') as $erreur)
                            <div class="invalid-feedback">{{ $erreur }}</div>
                        @endforeach
                    @enderror
                    <div class="form-text">
                        Séparateur : virgule (,) et/ou point-virgule (;). Syntaxe acceptée :
                        Prénom Nom &lt;adresse e-mail&gt;
                    </div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="mb-3">
            <label for="envoi-fiche-objet" class="form-label">Objet <x-required-field-marker /></label>
            <input type="text" id="envoi-fiche-objet" maxlength="250" required
                class="form-control @error('objet') is-invalid @enderror" wire:model="objet" />
            @error('objet')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="envoi-fiche-message" class="form-label">Message <x-required-field-marker /></label>
            <textarea id="envoi-fiche-message" rows="8" required
                class="form-control @error('message') is-invalid @enderror" wire:model="message"></textarea>
            @error('message')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text">
                Texte pré-rempli par le réglage « Message du mail d’envoi de la fiche d’intervention »
                (Paramètres › Gestion de parc).
            </div>
        </div>

        <div>
            <div class="form-label">Pièces jointes</div>
            <p class="mb-2">
                <i class="fa-light fa-file-pdf" aria-hidden="true"></i>
                <a href="{{ $urlPdf }}" target="_blank" rel="noopener">{{ $nomFichierPdf }}</a>
                <span class="text-body-secondary">— toujours joint au message.</span>
            </p>
            @forelse ($fichiersJoignables as $fichier)
                <div class="form-check">
                    <input type="checkbox" id="envoi-fiche-fichier-{{ $fichier->id }}" value="{{ $fichier->id }}"
                        class="form-check-input" wire:model="fichiers" />
                    <label for="envoi-fiche-fichier-{{ $fichier->id }}" class="form-check-label">
                        {{ $fichier->file_name }}
                        @if ($fichier->getCustomProperty('titre'))
                            <span class="text-body-secondary">({{ $fichier->getCustomProperty('titre') }})</span>
                        @endif
                        <span class="text-body-secondary">— {{ $fichier->human_readable_size }}</span>
                    </label>
                </div>
            @empty
                <p class="text-body-secondary mb-0">Aucun fichier joint aux comptes-rendus concernés.</p>
            @endforelse
        </div>
</x-modale-livewire>
