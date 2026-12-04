
const autoCompletion = {
    data : {},
    /**
     * Recherche d'adresse dans la BAN (Tom Select, recherche distante).
     *
     * @param $selectedElement ID du select connecté à l'api des adresses
     * @param inputs collection des ID des élement à mettre à jour
     * @param parentElement ID du conteneur parent de la liste (si contexte de modale ou équivalent)
     */
    address : function ($selectedElement, inputs = [], parentElement = null) {
        this.loadAddress($selectedElement, inputs, parentElement)
    },

    loadAddress ($element, inputs = {}, parentElement = null) {
        const select = document.getElementById($element);
        const self = this;

        if (! select) {
            return;
        }

        const instance = window.tomSelect.transformer(select, {
            placeholder: 'Rechercher une adresse dans la BAN...',
            valueField: 'id',
            labelField: 'text',
            searchField: [],
            allowEmptyOption: false,
            controlInput: '<input type="text" autocomplete="off" size="1" />',
            loadThrottle: 800,
            dropdownParent: parentElement ? document.getElementById(parentElement) : 'body',
            // Résultats déjà filtrés par l'API : pas de filtrage local.
            score: function () {
                return function () {
                    return 1;
                };
            },
            shouldLoad: function (query) {
                return query.length >= 3;
            },
            load: function (query, callback) {
                // Résultats d'une recherche précédente : remplacés par les nouveaux.
                this.clearOptions();

                fetch('https://data.geopf.fr/geocodage/search/?' + new URLSearchParams({ q: query }))
                    .then((response) => response.json())
                    .then((data) => {
                        self.data['raw'] = _getRawSelectData(data['features']);
                        callback(_getParsedSelectData(data['features']));
                    })
                    .catch(() => callback());
            },
            render: {
                not_loading: function (data) {
                    return data.input.length < 3
                        ? '<div class="no-results">Saisissez au moins 3 caractères</div>'
                        : null;
                },
                loading: function () {
                    return '<div class="no-results">Recherche…</div>';
                },
                no_results: function () {
                    return '<div class="no-results">Aucune adresse trouvée</div>';
                },
            },
        });

        _inputSelectedHandler(instance, inputs, self); // Gestionnaire d'évènement
    },
};

/**
 *
 * @param instance instance Tom Select
 * @param inputs
 * @param module
 * @private
 */
function _inputSelectedHandler(instance, inputs, module) {
    instance.on('item_add', function (value) {
        const {raw} = module.data;

        _bindInputsData(
            raw.find(item => item['id'] === value), // informations sur la valeur séléctionnée
            inputs
        );

        instance.clear(true);
    });
}

/**
 *  Affiche des informations dans le formulaire
 * @param value
 * @param inputs collection des ID HTML des différents elements
 * @private
 */
function _bindInputsData (value = '', inputs = []) {
    inputs.map(item => _setInputValue(item, value));
}

/**
 * Affecte une valeur à un champ.
 * @param selector
 * @param value
 * @returns
 */
function _setInputValue(selector, value) {
    $(selector['id']).val(value[selector['apiKey']]).addClass('animated pulse faster');
}

/**
 * Retourne les données au format Tom Select
 * @param data
 * @returns {{id: *, text: *}[]}
 * @private
 */
function _getParsedSelectData(data = []) {
    return data.map(item => {
        const {properties} = item;
        return {id: properties['id'], text: properties['label']}
    })
}

/**
 * Données API brutes
 * @param data
 * @returns {{lng: *, lat: *}[]}
 * @private
 */
function _getRawSelectData(data = []) {
    return data.map(item => {
        const {properties, geometry} = item;
        const {coordinates} = geometry;

        return {...properties, lng: coordinates[0], lat: coordinates[1]};
    })
}


module.exports = autoCompletion ;
