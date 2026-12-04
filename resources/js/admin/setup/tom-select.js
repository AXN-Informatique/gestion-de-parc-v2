/**
 * Tom Select sur toutes les listes déroulantes du back-office (style : horizon/components/_tom-select.scss).
 *
 * Le <select> d'origine reste dans le DOM (masqué) et garde sa valeur, son name, ses data-* et ses « change » :
 * select.value, select.selectedOptions, onchange et la soumission du formulaire fonctionnent comme sur un select natif.
 * L'instance est accessible par select.tomselect (disable(), enable(), setValue(), open()…).
 *
 * - Exclusion : data-tom-select="off" (listes pilotées par un script dédié, ex. recherche BAN, tag-picker, Livewire).
 * - Saisie libre : data-tom-select-create (chaque valeur tapée devient une option : étiquettes).
 * - Les classes du <select> sont copiées sur l'habillage à l'initialisation seulement : pour basculer ensuite
 *   is-invalid / d-none, passer par basculerClasse().
 * Espace client non concerné (pas de JS applicatif).
 */

import TomSelect from 'tom-select/base';
import checkboxOptions from 'tom-select/plugins/checkbox_options/plugin.js';
import removeButton from 'tom-select/plugins/remove_button/plugin.js';

TomSelect.define('checkbox_options', checkboxOptions);
TomSelect.define('remove_button', removeButton);

const SELECTEUR = 'select:not([data-tom-select="off"]):not(.tomselected)';

/** Au-delà de ce nombre d'options, la liste propose une recherche. */
const SEUIL_RECHERCHE = 8;

/** Libellé de l'option vide éventuelle, repris comme texte d'invite. */
function optionVide(select) {
    const option = Array.from(select.options).find(function (o) {
        return o.value === '';
    });

    return option ? option.textContent.trim() : null;
}

function transformer(select, options) {
    if (select.tomselect) {
        return select.tomselect;
    }

    const vide = optionVide(select);
    const creation = select.hasAttribute('data-tom-select-create');
    const recherche = creation || select.multiple || select.options.length > SEUIL_RECHERCHE;
    const placeholder = select.dataset.placeholder
        || (vide !== null && vide !== '' ? vide : (select.multiple ? 'Sélectionner…' : '—'));

    const plugins = [];

    if (select.multiple) {
        plugins.push('remove_button');
    }

    const instance = new TomSelect(select, Object.assign({
        plugins: plugins,
        placeholder: placeholder,
        // L'option vide reste sélectionnable comme sur un select natif.
        allowEmptyOption: ! select.multiple,
        // Sans recherche : la liste se pilote au clavier sans champ de saisie.
        controlInput: recherche ? '<input type="text" autocomplete="off" size="1" />' : null,
        create: creation,
        createOnBlur: creation,
        persist: ! creation,
        maxOptions: null,
        closeAfterSelect: ! select.multiple,
        // Rattachée au <body> pour échapper aux conteneurs qui rognent, sauf dans
        // une modale : un clic dans la liste fermerait la modale (x-trap) ou perdrait le focus.
        dropdownParent: select.closest('.modal, [x-trap], [x-trap\\.noscroll]') ? null : 'body',
        render: {
            option_create: function (data, escape) {
                return '<div class="create">Ajouter <strong>' + escape(data.input) + '</strong>…</div>';
            },
            no_results: function () {
                return '<div class="no-results">Aucun résultat</div>';
            },
            item: function (data, escape) {
                const classe = data.value === '' ? 'item ts-item-vide' : 'item';

                return '<div class="' + classe + '">' + escape(data.text) + '</div>';
            },
        },
    }, options || {}));

    // Sans champ de recherche, pas d'<input> pour porter l'invite : elle passe
    // sur le conteneur, affichée quand il est vide (horizon/components/_tom-select.scss).
    if (! instance.settings.controlInput && instance.settings.placeholder) {
        instance.control.dataset.placeholder = instance.settings.placeholder;
    }

    // Dans un .input-group, le <select> masqué passe dans l'habillage : il ne
    // compte plus comme enfant du groupe (arrondis et soudure de Bootstrap).
    if (select.parentElement?.classList.contains('input-group')) {
        instance.wrapper.prepend(select);
    }

    return instance;
}

/** Bascule une classe sur le <select> et sur son habillage Tom Select. */
function basculerClasse(select, classe, actif) {
    select.classList.toggle(classe, actif);
    select.tomselect?.wrapper.classList.toggle(classe, actif);
}

function initialiser(racine) {
    (racine || document).querySelectorAll(SELECTEUR).forEach(function (select) {
        // Barre de debug Laravel (développement) : ses listes restent natives.
        if (select.closest('.phpdebugbar')) {
            return;
        }

        transformer(select);
    });
}

/**
 * Liste d'un composant Livewire (composant Blade <x-liste-livewire>) : dans un conteneur wire:ignore,
 * <select> en data-tom-select="off". La valeur choisie remonte dans la propriété Livewire, sans requête immédiate.
 */
function lier(select, $wire, propriete, options) {
    const instance = transformer(select, options);

    select.addEventListener('change', function () {
        const valeur = instance.getValue();

        $wire.set(propriete, valeur ?? (select.multiple ? [] : ''), false);
    });

    return select;
}

window.TomSelect = TomSelect;
window.tomSelect = { initialiser, transformer, lier, basculerClasse };

// Bundle chargé en fin de <body> : initialisation immédiate, avant les scripts de page (@stack('scripts')).
initialiser(document);

// Listes rendues ou remplacées par Livewire après un échange.
document.addEventListener('livewire:init', function () {
    window.Livewire.hook('commit', function ({ succeed }) {
        succeed(function () {
            queueMicrotask(function () {
                initialiser(document);
            });
        });
    });
});
