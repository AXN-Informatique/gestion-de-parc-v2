
const autoCompletion = {
    data : {},
    /**
     *
     * @param $selectedElement input select connecté à l'api des adresses
     * @param inputs collection des ID des élement à mettre à jour
     * @param parentElement ID du conteneur parent pour le dropdown Select2 (si contexte de modale ou équivalent)
     */
    address : function ($selectedElement, inputs = [], parentElement = null) {
        this.loadAddress($selectedElement, inputs, parentElement)
    },

    loadAddress ($element, inputs = {}, parentElement = null) {
        const target = '#'+ $element;
        let self = this;

        const options = {
            minimumInputLength: 3,
            placeholder: 'Rechercher une adresse dans la BAN...',
            ajax: {
                url: 'https://data.geopf.fr/geocodage/search/',
                dataType: 'json',
                delay: 800,
                processResults: function (data, params) {
                    const results = _getParsedSelectData(data['features']);
                    self.data['raw'] = _getRawSelectData(data['features']);

                    return {results}
                }
            }
        };

        if (parentElement) {
            const dropdownParent = document.querySelector('#' + parentElement);
            if (dropdownParent) {
                options.dropdownParent = $(dropdownParent);
            }
        }

        $(target).select2(options);

        _inputSelectedHandler(target, inputs,  self); // Gestionnaire d'évènement
    },
};

/**
 *
 * @param target
 * @param inputs
 * @param module
 * @private
 */
function _inputSelectedHandler(target, inputs,  module) {
    $(target).on('select2:select', function (e) {

        const selectedItem = e.params.data;
        const {raw} = module.data;

        _bindInputsData(
            raw.find(item => item['id'] === selectedItem['id']), // informations sur la valeur séléctionnée
            inputs
        );

        $(this).val(null).trigger('change');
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
 * Retourne les données au fomat selec2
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
