(function() {

    let shiftKeyCaptureEventInitialized = false;
    let shiftKeyPressed = false;

    /**
     * Permet de modifier le tri des éléments d'un tableau en cliquant sur les
     * colonnes. Il est possible d'avoir un tri multicolonnes en maintenant la
     * touche shift appuyée.
     *
     * @param {NodeList|HTMLElement} elements
     * @param {String} uri
     * @param {Object} uriParams
     * @param {Object} sortParams
     */
    function sortableTableColumns(elements, uri, uriParams, sortParams) {

        // Initialise l'évènement pour la capture de l'appui sur la touche shift
        if (!shiftKeyCaptureEventInitialized) {
            document.addEventListener('keyup', e => { shiftKeyPressed = e.shiftKey; });
            document.addEventListener('keydown', e => { shiftKeyPressed = e.shiftKey; });
            shiftKeyCaptureEventInitialized = true;
        }

        // Gestion de plusieurs éléments
        if (elements instanceof NodeList || Array.isArray(elements)) {
            elements.forEach(el => sortableTableColumns(el, uri, uriParams, sortParams));
            return elements;
        }

        uriParams = Object.assign({ o: {} }, uriParams);

        const table = elements;

        // On applique les comportements sur les colonnes ciblées
        table.querySelectorAll('th[data-sortable-column]').forEach(th => {

            const columnName = th.dataset.sortableColumn;

            // Initialisation des classes CSS sur les colonnes en fonction des
            // paramètres de tri courants
            const direction = sortParams[columnName];

            th.classList.add('sortable');

            if (direction === 1) {
                th.classList.add('sortable-asc');
            } else if (direction === -1) {
                th.classList.add('sortable-desc');
            } else {
                th.classList.add('sortable-default');
            }

            // Au clic sur une colonne, on modifie le tri
            th.addEventListener('click', () => {
                let newDirection = 0;

                if (th.classList.contains('sortable-default')) {
                    newDirection = 1;
                } else if (th.classList.contains('sortable-asc')) {
                    newDirection = -1;
                }

                for (const i in sortParams) {
                    // On supprime tous les paramètres de tri dans l'URL
                    delete uriParams['o'][i];

                    // Si la touche shift est pressée, on remet tous les paramètres
                    // de tri dans l'URL (sauf celui cliqué car sera ajouté à la fin)
                    if (shiftKeyPressed && i !== columnName) {
                        uriParams['o'][i] = sortParams[i];
                    }
                }

                // On ajoute le nouveau paramètre de tri à l'URL
                uriParams['o'][columnName] = newDirection;

                location.href = uri + '?' + new URLSearchParams(flattenParams(uriParams)).toString();
            });
        });

        return table;
    }

    /**
     * Aplatit un objet imbriqué en notation bracket pour URLSearchParams.
     * Ex: { o: { name: 1 } } => { 'o[name]': 1 }
     *
     * @param {Object} obj
     * @param {String} prefix
     * @returns {Object}
     */
    function flattenParams(obj, prefix = '') {
        return Object.entries(obj).reduce((acc, [key, value]) => {
            const fullKey = prefix ? `${prefix}[${key}]` : key;
            if (value !== null && typeof value === 'object' && !Array.isArray(value)) {
                Object.assign(acc, flattenParams(value, fullKey));
            } else {
                acc[fullKey] = value;
            }
            return acc;
        }, {});
    }

    // Export global
    window.sortableTableColumns = sortableTableColumns;

})();