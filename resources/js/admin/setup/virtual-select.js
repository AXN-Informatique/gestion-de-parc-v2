/**
 * Virtual Select sur toutes les listes déroulantes du back-office.
 *
 * Chaque <select> est remplacé par un Virtual Select (virtual-select-plugin),
 * habillé comme un .form-select de Bootstrap (horizon/components/_virtual-select.scss).
 * Exclusion au cas par cas : attribut data-virtual-select="off" sur le select
 * (ex. recherche d'adresse BAN, restée sur select2 pour sa recherche distante).
 *
 * Virtual Select remplace le <select> par une <div> qui ne reprend que class, id,
 * name, disabled, multiple, placeholder et required : les attributs utiles qu'il
 * ignore (onchange des filtres de listing, data-*, title, aria-*) sont reportés
 * ici sur la <div>, qui reçoit aussi les événements « change ». La valeur part
 * avec le formulaire par un champ caché portant le même name.
 *
 * L'espace client n'est pas concerné (layout sans JavaScript applicatif).
 */

require('virtual-select-plugin/dist/virtual-select.min.js');

const SELECTEUR = 'select:not([data-virtual-select="off"])';

/**
 * Au-delà de ce nombre d'options, la liste propose une recherche.
 */
const SEUIL_RECHERCHE = 8;

/**
 * Attributs reportés tels quels du <select> sur la <div> de Virtual Select.
 */
function attributsAReporter(select) {
    return Array.from(select.attributes).filter(function (attribut) {
        return attribut.name === 'onchange'
            || attribut.name === 'title'
            || attribut.name.startsWith('aria-')
            || (attribut.name.startsWith('data-') && ! attribut.name.startsWith('data-vs-'));
    }).map(function (attribut) {
        return [attribut.name, attribut.value];
    });
}

function taille(select) {
    if (select.classList.contains('form-select-sm') || select.classList.contains('form-control-sm')) {
        return 'vs-sm';
    }

    if (select.classList.contains('form-select-lg') || select.classList.contains('form-control-lg')) {
        return 'vs-lg';
    }

    return '';
}

/**
 * Libellé de l'option vide éventuelle, repris comme texte d'invite.
 */
function optionVide(select) {
    const option = Array.from(select.options).find(function (o) {
        return o.value === '';
    });

    return option ? option.textContent.trim() : null;
}

function transformer(select, options) {
    const reportes = attributsAReporter(select);
    const vide = optionVide(select);

    const instance = window.VirtualSelect.init(Object.assign({
        ele: select,
        multiple: select.multiple,
        search: select.options.length > SEUIL_RECHERCHE,
        placeholder: vide !== null && vide !== '' ? vide : (select.multiple ? 'Sélectionner…' : '—'),
        // L'option vide reste sélectionnable comme sur un select natif, sans
        // bouton d'effacement en plus.
        hideClearButton: true,
        allowNewOption: false,
        autoSelectFirstOption: false,
        // Rattachée au <body> pour échapper aux conteneurs qui rognent, sauf dans
        // une modale : son piège à focus empêcherait d'atteindre la recherche.
        dropboxWrapper: select.closest('.modal, [x-trap], [x-trap\\.noscroll]') ? 'self' : 'body',
        zIndex: 1090,
        maxWidth: '100%',
        additionalClasses: ['vs-bootstrap', taille(select)].join(' ').trim(),
        searchPlaceholderText: 'Rechercher…',
        noOptionsText: 'Aucune option',
        noSearchResultsText: 'Aucun résultat',
        selectAllText: 'Tout sélectionner',
        optionsSelectedText: 'éléments sélectionnés',
        optionSelectedText: 'élément sélectionné',
        allOptionsSelectedText: 'Tous',
        clearButtonText: 'Effacer',
        moreText: 'de plus…',
        showSelectedOptionsFirst: select.multiple,
        silentInitialValueSet: true,
    }, options || {}));

    const element = instance.$ele;

    element.classList.add('vs-host');

    reportes.forEach(function ([nom, valeur]) {
        element.setAttribute(nom, valeur);
    });

    return instance;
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
 * Liste d'un composant Livewire : à placer dans un conteneur wire:ignore, le
 * <select> marqué data-virtual-select="off" (le script global l'ignore).
 * La valeur choisie remonte dans la propriété Livewire, sans requête immédiate.
 */
function lier(select, $wire, propriete, options) {
    const element = transformer(select, options).$ele;

    element.addEventListener('change', function () {
        $wire.set(propriete, element.value ?? (element.multiple ? [] : ''), false);
    });

    return element;
}

window.virtualSelect = { initialiser, transformer, lier };

// Le bundle est chargé en fin de <body> : le DOM est déjà là. Initialisation
// immédiate, avant les scripts de page (@stack('scripts')) qui trouvent ainsi
// directement les éléments Virtual Select.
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
