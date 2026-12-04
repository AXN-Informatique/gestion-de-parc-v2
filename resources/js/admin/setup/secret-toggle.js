/**
 * Bouton « afficher / masquer » d'une valeur secrète (mots de passe extranet…).
 *
 * <button data-secret-toggle="#cible"> : un <input type="password"> bascule en « text » ; tout autre élément
 * échange son texte masqué contre data-secret-value. Icône, aria-pressed et libellé accessible suivent l'état.
 * Délégation sur le document : fonctionne aussi dans les tiroirs et modales chargés après coup.
 */

const MASQUE = '••••••••';

function estAffiche(cible) {
    return cible instanceof HTMLInputElement
        ? cible.type === 'text'
        : cible.dataset.secretVisible === 'true';
}

function basculer(bouton, cible) {
    const afficher = ! estAffiche(cible);

    if (cible instanceof HTMLInputElement) {
        cible.type = afficher ? 'text' : 'password';
    } else {
        cible.textContent = afficher ? cible.dataset.secretValue : MASQUE;
        cible.dataset.secretVisible = String(afficher);
    }

    bouton.setAttribute('aria-pressed', String(afficher));
    bouton.setAttribute('aria-label', afficher ? 'Masquer le mot de passe' : 'Afficher le mot de passe');

    // FontAwesome tourne en mode SVG + JS : le <i> d'origine a été remplacé par
    // un <svg>. On repose un <i> neuf, que l'observateur de FontAwesome convertit.
    const icone = bouton.querySelector('svg, i');
    if (icone) {
        const nouvelle = document.createElement('i');
        nouvelle.className = afficher ? 'fa-light fa-eye-slash' : 'fa-light fa-eye';
        nouvelle.setAttribute('aria-hidden', 'true');
        icone.replaceWith(nouvelle);
    }
}

document.addEventListener('click', (evenement) => {
    const bouton = evenement.target.closest('[data-secret-toggle]');
    if (! bouton) {
        return;
    }

    const cible = document.querySelector(bouton.dataset.secretToggle);
    if (cible) {
        basculer(bouton, cible);
    }
});
