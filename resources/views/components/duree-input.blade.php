{{--
    Saisie d'une durée en heures + minutes, pour un champ stocké en minutes.

    Poste deux champs, `{name}_h` et `{name}_m` (ou `{name}_h[{cle}]` /
    `{name}_m[{cle}]` pour une durée indexée, ex. par site), que
    ContratMaintenanceRequest recompose en minutes sous `{name}` : la règle de
    validation et le message d'erreur restent ceux du champ en minutes.

    Durée négative (ex. solde initial repris en dette) : le signe se saisit sur
    les heures (« -0 » h 15 min vaut -15 min).

    Props :
    - name      nom du champ en minutes (ex. `solde_initial_minutes`)
    - minutes   valeur actuelle en minutes (null = 0)
    - cle       index optionnel (tableau indexé, ex. id de site)
    - id        id du champ heures (cible du <label for>), par défaut dérivé du nom
    - label     libellé accessible du groupe (lu avant « heures » / « minutes »)
    - negatif   autorise une durée négative
    - size      `sm` pour la variante compacte
    - modele    préfixe Livewire (ex. `champs.plafond_minutes`) : les champs se
                lient par `wire:model` à `{modele}_h` / `{modele}_m`, sans
                `name` ni valeur initiale (modales Livewire)
--}}
@props([
    'name',
    'minutes' => null,
    'cle' => null,
    'id' => null,
    'label' => null,
    'negatif' => false,
    'size' => null,
    'modele' => null,
])
@php
    $suffixeNom = $cle !== null ? '['.$cle.']' : '';
    $suffixeOld = $cle !== null ? '.'.$cle : '';
    $idHeures = $id ?? str_replace(['[', ']'], ['-', ''], $name.$suffixeNom).'-h';

    $minutes = (int) $minutes;
    $signe = $minutes < 0 ? '-' : '';
    $heuresParDefaut = $signe.intdiv(abs($minutes), 60);
    $minutesParDefaut = abs($minutes) % 60;

    $valeurHeures = old($name.'_h'.$suffixeOld, $heuresParDefaut);
    $valeurMinutes = old($name.'_m'.$suffixeOld, $minutesParDefaut);

    $enErreur = $errors->has($name.$suffixeOld) || $errors->has($name.'_h'.$suffixeOld) || $errors->has($name.'_m'.$suffixeOld);
@endphp
<span {{ $attributes->class(['input-group', 'duree-input', 'input-group-sm' => $size === 'sm', 'is-invalid' => $enErreur]) }}>
    {{-- type="text" + inputmode : un type="number" refuse « -0 », seule façon de saisir -0 h 15 min. --}}
    <input type="text" inputmode="{{ $negatif ? 'text' : 'numeric' }}"
        @if ($modele) wire:model="{{ $modele }}_h" id="{{ $idHeures }}" @else name="{{ $name }}_h{{ $suffixeNom }}" id="{{ $idHeures }}"
        value="{{ $valeurHeures }}" @endif
        pattern="{{ $negatif ? '-?[0-9]*' : '[0-9]*' }}"
        aria-label="{{ $label ? $label.', heures' : 'Heures' }}"
        @class(['form-control', 'is-invalid' => $enErreur]) />
    <span class="input-group-text">h</span>
    <input type="text" inputmode="numeric"
        @if ($modele) wire:model="{{ $modele }}_m" id="{{ $idHeures }}-m" @else name="{{ $name }}_m{{ $suffixeNom }}" id="{{ $idHeures }}-m"
        value="{{ $valeurMinutes }}" @endif
        pattern="[0-9]*" maxlength="2"
        aria-label="{{ $label ? $label.', minutes' : 'Minutes' }}"
        @class(['form-control', 'is-invalid' => $enErreur]) />
    <span class="input-group-text">min</span>
</span>
