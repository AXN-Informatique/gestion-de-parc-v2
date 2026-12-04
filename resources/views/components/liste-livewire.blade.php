{{--
    Liste déroulante Tom Select reliée à une propriété d'un composant Livewire.

    Tom Select remplace l'affichage du <select> : le conteneur est soustrait au
    morphing Livewire (wire:ignore) et la valeur remonte dans `$model` à chaque
    choix, sans requête immédiate (setup/tom-select.js, tomSelect.lier()).
    Pour réinitialiser la liste avec une nouvelle valeur, changer son `wire:key`.

    Usage :
        <x-liste-livewire model="champs.etat_id" id="ajout-etat" required>
            <option value="">—</option>
            …
        </x-liste-livewire>

    Les attributs (id, class, required, aria-*, data-*, x-on:change…) vont sur le
    <select>, sauf wire:key, posé sur le conteneur. `$options` : réglages Tom
    Select propres à cette liste.
--}}
@props([
    'model',
    'options' => [],
])
<div wire:ignore {{ $attributes->only('wire:key') }} x-data
    x-init="window.tomSelect.lier($refs.liste, $wire, @js($model), @js((object) $options))">
    <select x-ref="liste" data-tom-select="off" {{ $attributes->except('wire:key')->class('form-select') }}>
        {{ $slot }}
    </select>
</div>
