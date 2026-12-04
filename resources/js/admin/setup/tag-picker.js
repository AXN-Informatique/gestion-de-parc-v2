/**
 * Sélecteur à étiquettes ([data-tag-picker]) : remplace les listes de cases à cocher des blocs d'association (fiche poste).
 *
 * - Catalogue catégorisé (« Catégorie - Élément ») : choix d'une catégorie puis d'éléments ; les choix s'additionnent.
 * - Catalogue simple : une liste à choix multiples avec recherche.
 * Chaque étiquette retirable porte un champ caché name="ids[]" (data-tag-picker-name) : le POST reste celui des anciennes cases.
 * Option « bascule » (ex. imprimante « Locale ») : bouton dans l'étiquette + champ caché supplémentaire quand il est actif.
 * Les listes sont des Tom Select (setup/tom-select.js) sans name. Libellés issus de la base : échappés au rendu / textContent.
 * La liste des éléments n'affiche pas ses choix (déjà en étiquettes) : son invite donne leur nombre.
 */

const SEUIL_RECHERCHE = 8;

function comparer(a, b) {
    return a.libelle.localeCompare(b.libelle, 'fr', { numeric: true, sensitivity: 'base' });
}

function creerElement(balise, classe, texte) {
    const element = document.createElement(balise);

    if (classe) {
        element.className = classe;
    }

    if (texte !== undefined) {
        element.textContent = texte;
    }

    return element;
}

function champCache(nom, valeur) {
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = nom;
    input.value = valeur;

    return input;
}

function initialiserSelecteur(racine) {
    if (racine.dataset.tagPickerReady === '1') {
        return;
    }

    racine.dataset.tagPickerReady = '1';

    const donnees = JSON.parse(racine.querySelector('[data-tag-picker-data]').textContent);
    const nomChamp = donnees.name || 'ids[]';
    const bascule = donnees.bascule || null;

    const parId = new Map(donnees.entrees.map(function (entree) {
        return [entree.id, entree];
    }));

    const selection = new Set(donnees.selection.map(String).filter(function (id) {
        return parId.has(id);
    }));
    const actifs = new Set(bascule ? bascule.actifs.map(String) : []);
    const etatInitial = JSON.stringify(etat());

    const listeEtiquettes = racine.querySelector('[data-tag-picker-tags]');
    const messageVide = racine.querySelector('[data-tag-picker-empty]');
    const compteur = racine.closest('[data-tag-picker-card]')?.querySelector('[data-tag-picker-count]');
    const statut = racine.querySelector('[data-tag-picker-status]');
    const bouton = racine.querySelector('[data-tag-picker-submit]');
    const selectCategorie = racine.querySelector('[data-tag-picker-categorie]');
    const selectElements = racine.querySelector('[data-tag-picker-elements]');

    let categorieCourante = null;
    let synchronisation = false;

    function etat() {
        return {
            selection: Array.from(selection).sort(),
            actifs: Array.from(actifs).filter(function (id) {
                return selection.has(id);
            }).sort(),
        };
    }

    function entreesVisibles() {
        if (! donnees.categorise) {
            return donnees.entrees;
        }

        if (categorieCourante === null) {
            return [];
        }

        return donnees.entrees.filter(function (entree) {
            return entree.categorie === categorieCourante;
        }).sort(comparer);
    }

    selectElements.setAttribute('aria-labelledby', selectElements.dataset.tagPickerLabel);

    const elements = window.tomSelect.transformer(selectElements, {
        plugins: ['checkbox_options'],
        options: [],
        hideSelected: false,
        closeAfterSelect: false,
        allowEmptyOption: false,
        controlInput: '<input type="text" autocomplete="off" size="1" />',
        placeholder: invite(),
        // Les libellés sont déjà dans les étiquettes : la liste n'affiche que le nombre (invite).
        render: {
            item: function () {
                return '<div class="item d-none"></div>';
            },
            no_results: function () {
                return '<div class="no-results">Aucun résultat</div>';
            },
        },
    });

    elements.wrapper.classList.add('tag-picker__select');

    function invite() {
        if (donnees.categorise && categorieCourante === null) {
            return 'Choisissez d’abord une catégorie';
        }

        const nombre = entreesVisibles().filter(function (entree) {
            return selection.has(entree.id);
        }).length;

        if (nombre === 0) {
            return 'Ajouter…';
        }

        return nombre + (nombre > 1 ? ' éléments sélectionnés' : ' élément sélectionné');
    }

    function majInvite() {
        elements.settings.placeholder = invite();
        elements.control_input.placeholder = elements.settings.placeholder;
    }

    function chargerOptions() {
        const visibles = entreesVisibles();

        synchronisation = true;
        elements.clear(true);
        elements.clearOptions();
        elements.addOptions(visibles.map(function (entree) {
            return { text: entree.libelle, value: entree.id };
        }));
        elements.setValue(visibles.filter(function (entree) {
            return selection.has(entree.id);
        }).map(function (entree) {
            return entree.id;
        }), true);
        elements.refreshOptions(false);
        synchronisation = false;

        if (donnees.categorise && categorieCourante === null) {
            elements.disable();
        } else {
            elements.enable();
        }

        majInvite();
    }

    selectElements.addEventListener('change', function () {
        if (synchronisation) {
            return;
        }

        const valeurs = new Set(elements.getValue().map(String));

        entreesVisibles().forEach(function (entree) {
            if (valeurs.has(entree.id)) {
                selection.add(entree.id);
            } else {
                selection.delete(entree.id);
            }
        });

        majInvite();
        rendre();
    });

    if (selectCategorie) {
        selectCategorie.setAttribute('aria-labelledby', selectCategorie.dataset.tagPickerLabel);

        window.tomSelect.transformer(selectCategorie, {
            allowEmptyOption: false,
            controlInput: donnees.categories.length > SEUIL_RECHERCHE ? '<input type="text" autocomplete="off" size="1" />' : null,
            placeholder: 'Choisir une catégorie…',
        });

        selectCategorie.addEventListener('change', function () {
            categorieCourante = selectCategorie.value !== '' ? selectCategorie.value : null;
            chargerOptions();

            // Enchaînement : la catégorie choisie, on ouvre la liste des éléments.
            if (categorieCourante !== null) {
                window.requestAnimationFrame(function () {
                    elements.focus();
                    elements.open();
                });
            }
        });
    }

    function retirer(id) {
        selection.delete(id);
        actifs.delete(id);
        chargerOptions();
        rendre();
    }

    function etiquette(entree) {
        const li = creerElement('li', 'tag-picker__tag');
        li.dataset.id = entree.id;

        if (donnees.categorise) {
            li.appendChild(creerElement('span', 'tag-picker__tag-category', entree.categorie));
        }

        li.appendChild(creerElement('span', 'tag-picker__tag-label', entree.libelle));
        li.appendChild(champCache(nomChamp, entree.id));

        if (bascule) {
            const estActif = actifs.has(entree.id);
            const boutonBascule = creerElement('button', 'tag-picker__toggle', bascule.libelle);
            boutonBascule.type = 'button';
            boutonBascule.setAttribute('aria-pressed', estActif ? 'true' : 'false');
            boutonBascule.title = bascule.libelle + ' : ' + entree.complet;
            boutonBascule.addEventListener('click', function () {
                if (actifs.has(entree.id)) {
                    actifs.delete(entree.id);
                } else {
                    actifs.add(entree.id);
                }

                rendre(entree.id, '.tag-picker__toggle');
            });
            li.appendChild(boutonBascule);

            if (estActif) {
                li.appendChild(champCache(bascule.name, entree.id));
            }
        }

        const boutonRetirer = creerElement('button', 'tag-picker__remove');
        boutonRetirer.type = 'button';
        boutonRetirer.setAttribute('aria-label', 'Retirer ' + entree.complet);
        boutonRetirer.title = 'Retirer';
        boutonRetirer.appendChild(creerElement('i', 'fa-light fa-xmark'));
        boutonRetirer.firstChild.setAttribute('aria-hidden', 'true');
        boutonRetirer.addEventListener('click', function () {
            // Le focus passe à l'étiquette suivante (ou précédente), sinon à la liste.
            const voisin = li.nextElementSibling || li.previousElementSibling;
            const idVoisin = voisin ? voisin.dataset.id : null;

            retirer(entree.id);

            const cible = idVoisin
                ? listeEtiquettes.querySelector('[data-id="' + CSS.escape(idVoisin) + '"] .tag-picker__remove')
                : null;

            if (cible) {
                cible.focus();
            } else if (! elements.isDisabled) {
                elements.focus();
            }
        });
        li.appendChild(boutonRetirer);

        return li;
    }

    function trierSelection() {
        return Array.from(selection).map(function (id) {
            return parId.get(id);
        }).filter(Boolean).sort(function (a, b) {
            if (donnees.categorise && a.categorie !== b.categorie) {
                return donnees.categories.indexOf(a.categorie) - donnees.categories.indexOf(b.categorie);
            }

            return comparer(a, b);
        });
    }

    function rendre(idFocus, selecteurFocus) {
        listeEtiquettes.replaceChildren.apply(listeEtiquettes, trierSelection().map(etiquette));

        messageVide.hidden = selection.size > 0;

        if (compteur) {
            compteur.textContent = String(selection.size);
        }

        const modifie = JSON.stringify(etat()) !== etatInitial;

        racine.classList.toggle('is-dirty', modifie);
        statut.textContent = modifie ? 'Modifications non enregistrées' : '';
        bouton.classList.toggle('btn-primary', modifie);
        bouton.classList.toggle('btn-outline-primary', ! modifie);

        if (idFocus) {
            listeEtiquettes.querySelector('[data-id="' + CSS.escape(idFocus) + '"] ' + selecteurFocus)?.focus();
        }
    }

    chargerOptions();
    rendre();
}

function initialiser(racine) {
    (racine || document).querySelectorAll('[data-tag-picker]').forEach(initialiserSelecteur);
}

window.tagPicker = { initialiser };

initialiser(document);
