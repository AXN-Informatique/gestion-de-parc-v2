{{--
    Coquille de modale des composants Livewire du back-office (envoi de la fiche
    par e-mail, ajout d'un compte-rendu…) : à utiliser comme élément racine de
    la vue du composant.

    Alpine pilote l'affichage : ouverture sur l'événement navigateur
    `$evenement` (bouton : x-on:click="$dispatch('…')"), fermeture par Échap, la
    croix, « Annuler » ou un clic hors de la boîte ; `x-trap` garde le focus dans
    la modale et bloque le défilement de la page. L'état Alpine survit aux
    échanges Livewire : la modale reste ouverte sur une erreur de validation.

    La visibilité passe par x-bind:style et non x-show sur un style écrit en
    dur : le morphing Livewire réinitialiserait ce style après chaque échange.
--}}
@props([
    'id',
    'evenement',
    'titre',
    'icone' => null,
    'taille' => 'modal-lg',
    'action',
    'libelleBouton' => 'Enregistrer',
    'iconeBouton' => 'floppy-disk',
])

<div x-data="{ ouvert: false }"
    x-on:{{ $evenement }}.window="ouvert = true"
    x-on:keydown.escape.window="ouvert = false"
    {{ $attributes }}>

    <div class="modal-backdrop fade show" style="display: none;"
        x-bind:style="ouvert ? 'display: block;' : 'display: none;'"></div>

    <div class="modal" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-titre"
        style="display: none;" x-bind:style="ouvert ? 'display: block;' : 'display: none;'"
        x-on:click.self="ouvert = false">
        <div class="modal-dialog {{ $taille }} modal-dialog-scrollable" x-show="ouvert" x-transition
            x-trap.noscroll="ouvert">
            <form class="modal-content" wire:submit="{{ $action }}" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title h5" id="{{ $id }}-titre">
                        @if ($icone)
                            <i class="fa-light fa-{{ $icone }}" aria-hidden="true"></i>
                        @endif
                        {{ $titre }}
                    </h2>
                    <button type="button" class="btn-close" aria-label="Fermer" x-on:click="ouvert = false"></button>
                </div>

                <div class="modal-body">
                    {{ $slot }}
                </div>

                <div class="modal-footer justify-content-between">
                    <div class="text-body-secondary small">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-outline-secondary" x-on:click="ouvert = false">Annuler</button>
                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="{{ $action }}">
                            <span class="spinner-border spinner-border-sm" wire:loading wire:target="{{ $action }}" aria-hidden="true"></span>
                            <i class="fa-light fa-{{ $iconeBouton }}" wire:loading.remove wire:target="{{ $action }}" aria-hidden="true"></i>
                            {{ $libelleBouton }}
                        </button>
                    </div>
                </div>
            </form>
        </div><!-- .modal-dialog -->
    </div><!-- .modal -->
</div>
