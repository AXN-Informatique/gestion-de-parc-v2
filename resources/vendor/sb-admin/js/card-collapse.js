export default class CardCollapse {

    init() {

        let collapseCards = document.querySelectorAll('.card-sb-collapse')
        let collapseCount = 0;

        collapseCards.forEach(function (collapseCard) {
            let cardHeader = collapseCard.querySelector('.card-header')

            // Vérification que les éléments requis existent
            if (!cardHeader) {
                return
            }

            let cardToolsButton = cardHeader.querySelector('.card-tools button')

            collapseCount++;

            cardHeader.style.cursor = 'pointer'

            // Ajout de la div encadrante
            let collapseDiv = document.createElement('div')
            collapseDiv.id = 'collapse-' + collapseCount
            collapseDiv.classList.add('collapse')

            if (!collapseCard.classList.contains('collapsed-card')) {
                collapseDiv.classList.add('show')
                if (cardToolsButton) {
                    cardToolsButton.innerHTML = '<i class="fal fa-minus"></i>'
                }
            } else {
                cardHeader.style.borderBottom = 'none'
            }

            // Collecter tous les éléments après le card-header
            // (card-body, list-group, card-footer, etc.)
            let elementsToCollapse = []
            let siblings = collapseCard.children
            let afterHeader = false

            for (let i = 0; i < siblings.length; i++) {
                let sibling = siblings[i]
                if (sibling === cardHeader) {
                    afterHeader = true
                    continue
                }
                if (afterHeader) {
                    elementsToCollapse.push(sibling)
                }
            }

            // Ajouter tous les éléments dans la div encadrante
            elementsToCollapse.forEach(function (element) {
                collapseDiv.appendChild(element)
            })

            // Ajouter la div collapsible dans la carte
            collapseCard.appendChild(collapseDiv)

            // Marquer la card comme initialisée (désactive le CSS anti-FOUC)
            collapseCard.classList.add('collapse-initialized')

            // Créer l'instance Bootstrap Collapse UNE SEULE FOIS
            const bsCollapse = new bootstrap.Collapse(collapseDiv, {
                toggle: false
            })

            // Ajouter l'événement de clic pour ouvrir/fermer le collapse
            cardHeader.addEventListener('click', function () {
                bsCollapse.toggle()
            })

            // A l'ouverture de la card
            collapseDiv.addEventListener('show.bs.collapse', function (event) {
                if (event.target !== collapseDiv) {
                    return
                }
                cardHeader.style.borderBottom = 'inherit'
            })

            // Quand la card est ouverte
            collapseDiv.addEventListener('shown.bs.collapse', function (event) {
                if (event.target !== collapseDiv) {
                    return
                }
                if (cardToolsButton) {
                    cardToolsButton.innerHTML = '<i class="fal fa-minus"></i>'
                }
            })

            // Quand la card est fermée
            collapseDiv.addEventListener('hidden.bs.collapse', function (event) {
                if (event.target !== collapseDiv) {
                    return
                }
                if (cardToolsButton) {
                    cardToolsButton.innerHTML = '<i class="fal fa-plus"></i>'
                }
                cardHeader.style.borderBottom = 'none'
            })
        })
    }
}
