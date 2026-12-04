/**
 * Accordéon de l'aperçu des demandes d'intervention (fiche client).
 *
 * <ul data-accordeon-demandes> : chaque <li class="di"> a un bouton .di__row (aria-expanded) et un panneau .di__panel.
 * Une seule ligne ouverte ; ↑/↓/Début/Fin déplacent le focus, Échap replie. Pas de collapse Bootstrap (gère mal ↑/↓).
 * Délégation sur le document : fonctionne aussi pour un contenu chargé après coup.
 */

const SELECTEUR = '[data-accordeon-demandes]';

const reduireMouvement = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function ouvrir(li, ouvert) {
    const bouton = li.querySelector('.di__row');
    const panneau = li.querySelector('.di__panel');

    bouton.setAttribute('aria-expanded', String(ouvert));

    if (ouvert) {
        panneau.hidden = false;
        // Deux frames : laisse le navigateur peindre l'état replié avant la transition.
        requestAnimationFrame(() => requestAnimationFrame(() => li.classList.add('is-open')));

        return;
    }

    li.classList.remove('is-open');

    const finir = () => {
        if (! li.classList.contains('is-open')) {
            panneau.hidden = true;
        }
    };

    if (reduireMouvement()) {
        finir();
    } else {
        panneau.addEventListener('transitionend', finir, { once: true });
    }
}

function basculer(liste, li) {
    const ouvrir_ = ! li.classList.contains('is-open');

    liste.querySelectorAll('.di.is-open').forEach((autre) => {
        if (autre !== li) {
            ouvrir(autre, false);
        }
    });

    ouvrir(li, ouvrir_);

    if (ouvrir_) {
        setTimeout(() => li.scrollIntoView({ block: 'nearest', behavior: reduireMouvement() ? 'auto' : 'smooth' }), 320);
    }
}

document.addEventListener('click', (evenement) => {
    const bouton = evenement.target.closest(`${SELECTEUR} .di__row`);

    if (bouton) {
        basculer(bouton.closest(SELECTEUR), bouton.closest('.di'));
    }
});

document.addEventListener('keydown', (evenement) => {
    const liste = evenement.target.closest(SELECTEUR);

    if (! liste) {
        return;
    }

    const bouton = evenement.target.closest('.di__row');

    // Échap depuis un lien du panneau : on replie et on rend le focus à la ligne.
    if (! bouton) {
        if (evenement.key === 'Escape') {
            const li = evenement.target.closest('.di');

            if (li) {
                ouvrir(li, false);
                li.querySelector('.di__row').focus();
            }
        }

        return;
    }

    const lignes = [...liste.querySelectorAll('.di__row')];
    const i = lignes.indexOf(bouton);
    const aller = (j) => {
        evenement.preventDefault();
        lignes[Math.max(0, Math.min(lignes.length - 1, j))].focus();
    };

    switch (evenement.key) {
        case 'ArrowDown': aller(i + 1); break;
        case 'ArrowUp': aller(i - 1); break;
        case 'Home': aller(0); break;
        case 'End': aller(lignes.length - 1); break;
        case 'Escape': {
            const li = bouton.closest('.di');

            if (li.classList.contains('is-open')) {
                evenement.preventDefault();
                ouvrir(li, false);
            }

            break;
        }
    }
});
