/**
 * Gestion carte leaflet avec Leaflet.markercluster
 */
class mapCluster {

    /**
     * Constructeur
     *
     * @param {string} id
     * @param {integer} zoom
     * @param {array} gps
     */
    constructor(id = 'map', zoom = 13, gps = ['46.5', '2']) {
        this.mapElement = document.getElementById(id);
        if (!this.mapElement) return null;

        this.map = L.map(id, {
            scrollWheelZoom: false
        }).setView([gps[0], gps[1]], zoom);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; <a href="http://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        }).addTo(this.map);

        this.group = L.featureGroup().addTo(this.map);
        this.markerClusterGroup = L.markerClusterGroup().addTo(this.group);

        return this;
    }

    /**
     * Ajustement automatique des limites (centrage et zoom)
     */
    fitBounds() {
        if ((this.group.getBounds()).isValid()) {
            this.map.fitBounds(this.group.getBounds());
        }
    }

    /**
     * Ajout des marqueurs sur la carte
     * @param {*} dataMarkers
     */
    addMarkers(dataMarkers = []) {
        Object.entries(dataMarkers).forEach(([key, dataMarker]) => {
            this.addMarker(dataMarker, key);
        });
        this.fitBounds();
    }

    /**
     * Ajout d'un marqueur sur la carte
     * @param {*} dataMarker
     * @returns
     */
    addMarker(dataMarker) {
        // Vérification validitié coordonnées
        if (!mapCluster.#isLatitude(dataMarker.latitude) || !mapCluster.#isLongitude(dataMarker.longitude)) {
            return false;
        }

        // Marqueur
        var marker = L.marker([dataMarker.latitude, dataMarker.longitude], {
            icon: mapCluster.#getIcon(dataMarker.couleur)
        });

        // Infobulle
        if (dataMarker.infobulle) {
            marker.bindPopup(dataMarker.infobulle);
        }

        // Ajout du marqueur
        marker.addTo(this.markerClusterGroup);

        // Affichage infobulle
        if (dataMarker.affichageInfobulle) {
            marker.openPopup();
        }
    }

    /**
     * Efface les marqueurs
     */
    clearMarkers() {
        this.markerClusterGroup.clearLayers();
    }

    /**
     * Ajout d'un fix pour les composants Bootstrap (modal, collapse, ...)
     * @param {string} type
     * @param {boolean} fitBounds
     * @example fixBootstrap('modal')
     */
    fixBootstrap(type = null, fitBounds = false) {
        // Liste des composants Bootstrap
        const composants = {
            modal: {
                selector: '.modal',
                event: 'shown.bs.modal'
            },
            collapse: {
                selector: '.collapse',
                event: 'shown.bs.collapse'
            },
        };

        const composant = composants[type];
        if (!composants[type]) return;

        const foundElement = this.mapElement.closest(composant.selector);
        if (!foundElement) return;

        foundElement.addEventListener(composant.event, () => {
            setTimeout(() => {
                this.map?.invalidateSize();
                if (fitBounds) {
                    this.fitBounds();
                }
            }, 150);
        });
    }

    /**
     * Vérifie si latitude est Ok
     * @param {*} latitude
     * @returns
     */
    static #isLatitude(latitude) {
        return (isFinite(latitude) && Math.abs(latitude) <= 90);
    }

    /**
     * Vérifie si longitude est Ok
     * @param {*} longitude
     * @returns
     */
    static #isLongitude(longitude) {
        return (isFinite(longitude) && Math.abs(longitude) <= 180);
    }

    /**
     * Retourne l'icone
     * @param {color} color
     * @returns
     */
    static #getIcon(color = '#333333') {
        var icon = L.divIcon({
            html: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512"><path fill="' + color + '" d="M192 0C85.903 0 0 86.014 0 192c0 71.117 23.991 93.341 151.271 297.424 18.785 30.119 62.694 30.083 81.457 0C360.075 285.234 384 263.103 384 192 384 85.903 297.986 0 192 0zm0 464C64.576 259.686 48 246.788 48 192c0-79.529 64.471-144 144-144s144 64.471 144 144c0 54.553-15.166 65.425-144 272zm-80-272c0-44.183 35.817-80 80-80s80 35.817 80 80-35.817 80-80 80-80-35.817-80-80z"/></svg>',
            iconSize: [23, 30],
            iconAnchor: [11.5, 15],
            popupAnchor: [0, -15],
        });

        return icon;
    }
}
