/**
 * Affiche un bloc seulement quand une case à cocher est cochée.
 *
 * <div class="collapse" data-visible-si="#case"> se déplie (Bootstrap Collapse) si la case ciblée est cochée.
 * État initial posé côté serveur (classe « show ») contre le flash. Les champs repliés restent soumis.
 */

function synchroniser(bloc) {
    const caseACocher = document.querySelector(bloc.dataset.visibleSi);
    if (! caseACocher) {
        return;
    }

    const repli = window.bootstrap.Collapse.getOrCreateInstance(bloc, { toggle: false });
    caseACocher.checked ? repli.show() : repli.hide();
}

document.addEventListener('change', (evenement) => {
    if (! (evenement.target instanceof HTMLInputElement) || ! evenement.target.id) {
        return;
    }

    document.querySelectorAll(`[data-visible-si="#${CSS.escape(evenement.target.id)}"]`).forEach(synchroniser);
});
