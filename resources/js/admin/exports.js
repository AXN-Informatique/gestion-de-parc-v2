/**
 * Écran « Exports » (admin/exports) : lignes dépliables, critères (dont « Heures d'un client », dans sa ligne) et téléchargement.
 *
 * Le téléchargement passe par fetch puis un lien temporaire plutôt que par une navigation : l'écran peut ainsi afficher la
 * durée écoulée d'un export lourd, remonter une erreur sans quitter la page et ne pas bloquer les autres lignes.
 * Style : resources/sass/admin/horizon/components/_exports.scss.
 */

(function () {
    const page = document.getElementById('ex-page');

    if (! page) {
        return;
    }

    const MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    const live = document.getElementById('ex-live');

    const echappe = (texte) => String(texte).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const formatDate = (valeur) => (valeur ? valeur.split('-').reverse().join('/') : '');
    const formatMois = (valeur) => {
        if (! valeur) {
            return '';
        }

        const [annee, mois] = valeur.split('-');

        return MOIS[Number(mois) - 1] + ' ' + annee;
    };
    const annonce = (texte) => {
        live.textContent = '';
        setTimeout(() => { live.textContent = texte; }, 30);
    };
    const ligne = (cle) => document.querySelector('tr.ex-row[data-cle="' + cle + '"]');
    const valeur = (id) => {
        const el = document.getElementById(id);

        return el ? el.value : '';
    };

    /* ---------- Récapitulatif « Vous allez exporter… » ---------- */

    const clientSelect = document.getElementById('ex-hc-client');
    const contratSelect = document.getElementById('ex-hc-contrat');
    const moisInput = document.getElementById('ex-mois');

    function libelleClient() {
        return clientSelect.selectedOptions[0] && clientSelect.value ? clientSelect.selectedOptions[0].textContent.trim() : '';
    }

    function slug(texte) {
        return texte.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    }

    function periode(du, au, libelle) {
        if (du && au) {
            return ' ' + libelle + ' du ' + formatDate(du) + ' au ' + formatDate(au);
        }

        if (du) {
            return ' ' + libelle + ' à partir du ' + formatDate(du);
        }

        return au ? ' ' + libelle + ' jusqu’au ' + formatDate(au) : '';
    }

    /** @returns {{valide: boolean, texte: string, fichier: string}} */
    function etat(cle) {
        const bloc = document.querySelector('[data-recap="' + cle + '"]');

        if (cle === 'cm-liste') {
            const mois = valeur('ex-mois');

            return {
                valide: mois !== '',
                texte: mois
                    ? 'Vous allez exporter <strong>' + echappe(bloc.dataset.recapModele.replace('{mois}', formatMois(mois))) + '</strong>.'
                    : 'Indiquez le mois à exporter : le récapitulatif apparaîtra ici.',
                fichier: mois ? bloc.dataset.fichierModele.replace('{mois}', mois) : '',
            };
        }

        if (cle === 'heures-client') {
            const client = libelleClient();

            if (! client) {
                return { valide: false, texte: 'Choisissez un client : le récapitulatif apparaîtra ici.', fichier: '' };
            }

            const contrat = contratSelect.value;
            let texte = 'Vous allez exporter <strong>les heures d’intervention du client ' + echappe(client) + '</strong>';

            if (contrat === 'hors-contrat') {
                texte += ', hors contrat';
            } else if (contrat) {
                texte += ', contrat ' + echappe(contratSelect.selectedOptions[0].textContent.split(' — ')[0].trim());
            } else {
                texte += ', tous contrats';
            }

            const periodes = [
                periode(valeur('ex-hc-dem-du'), valeur('ex-hc-dem-au'), 'demandes'),
                periode(valeur('ex-hc-int-du'), valeur('ex-hc-int-au'), 'interventions'),
            ].filter(Boolean);

            texte += periodes.length ? ', pour les' + periodes.join(' et les') : ', sur toute la période';

            return { valide: true, texte: texte + '.', fichier: 'heures-interventions-' + slug(client) + '.xlsx' };
        }

        return { valide: true, texte: '', fichier: '' };
    }

    function majRecap(cle) {
        const e = etat(cle);

        document.querySelectorAll('[data-recap="' + cle + '"]').forEach((bloc) => {
            if (cle === 'cm-liste' || cle === 'heures-client') {
                bloc.querySelector('.ex-recap-texte').innerHTML = e.texte;
                bloc.querySelector('.ex-recap-fichier').textContent = e.fichier;
            }

            bloc.classList.toggle('is-incomplete', ! e.valide);
        });
    }

    /* ---------- Lignes dépliables ---------- */

    // Un seul détail ouvert à la fois : en ouvrir un referme l'autre.
    const lignes = Array.from(document.querySelectorAll('tr.ex-row'));

    function definirOuvert(tr, ouvre) {
        const detail = document.getElementById('ex-detail-' + tr.dataset.cle);

        tr.querySelector('.ex-toggle').setAttribute('aria-expanded', String(ouvre));
        detail.classList.toggle('is-open', ouvre);
        detail.querySelector('.ex-collapse').inert = ! ouvre;
        tr.classList.toggle('is-open', ouvre);
    }

    lignes.forEach((tr) => {
        const bouton = tr.querySelector('.ex-toggle');
        const basculer = () => {
            const ouvre = bouton.getAttribute('aria-expanded') !== 'true';

            if (ouvre) {
                lignes.filter((autre) => autre !== tr).forEach((autre) => definirOuvert(autre, false));
            }

            definirOuvert(tr, ouvre);
        };

        bouton.addEventListener('click', basculer);
        tr.querySelector('.ex-title-btn').addEventListener('click', () => {
            basculer();
            bouton.focus();
        });
    });

    /* ---------- Téléchargement ---------- */

    function nomFichier(reponse, defaut) {
        const entete = reponse.headers.get('Content-Disposition') || '';
        const m = /filename\*=UTF-8''([^;]+)|filename="?([^";]+)"?/i.exec(entete);

        return m ? decodeURIComponent(m[1] || m[2]) : defaut;
    }

    function messageErreur(statut) {
        if (statut === 422) {
            return 'Critères refusés : vérifiez les champs.';
        }

        if (statut === 403) {
            return 'Droit manquant pour cet export.';
        }

        return 'La génération a échoué (erreur ' + statut + '). Réessayez ; si cela persiste, contactez le support.';
    }

    /**
     * @param {HTMLElement} ligneEl  ligne du tableau (porte l'état « en cours »)
     * @param {HTMLElement} bouton   bouton qui a lancé l'export
     * @param {string} url
     * @param {string} titre
     * @param {string} fichierDefaut
     * @param {boolean} lourd
     */
    async function telecharger(ligneEl, bouton, url, titre, fichierDefaut, lourd) {
        if (ligneEl.classList.contains('is-running')) {
            return;
        }

        const cellule = ligneEl.querySelector('.ex-cell-last');
        const origine = bouton.innerHTML;
        cellule.querySelectorAll('.ex-note, .ex-progress').forEach((n) => n.remove());
        ligneEl.classList.add('is-running');
        ligneEl.setAttribute('aria-busy', 'true');
        bouton.disabled = true;

        const barre = document.createElement('span');
        barre.className = 'ex-progress';
        barre.setAttribute('aria-hidden', 'true');
        barre.innerHTML = '<span></span>';
        cellule.appendChild(barre);

        const debut = Date.now();
        const cible = lourd ? 30000 : 4000;
        const tick = setInterval(() => {
            const ecoule = Date.now() - debut;

            bouton.innerHTML = '<i class="fa-light fa-spinner-third fa-spin" aria-hidden="true"></i> Génération… ' + Math.max(1, Math.round(ecoule / 1000)) + ' s';
            barre.firstChild.style.width = Math.min(95, ecoule / cible * 100) + '%';
        }, 250);
        bouton.innerHTML = '<i class="fa-light fa-spinner-third fa-spin" aria-hidden="true"></i> Génération… 1 s';
        annonce(titre + ' : génération en cours.');

        const note = document.createElement('span');
        note.className = 'ex-note';

        try {
            const reponse = await fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } });

            if (! reponse.ok) {
                throw new Error(String(reponse.status));
            }

            const blob = await reponse.blob();
            const nom = nomFichier(reponse, fichierDefaut);
            const lien = document.createElement('a');
            lien.href = URL.createObjectURL(blob);
            lien.download = nom;
            document.body.appendChild(lien);
            lien.click();
            lien.remove();
            setTimeout(() => URL.revokeObjectURL(lien.href), 10000);

            note.classList.add('is-ok');
            note.innerHTML = '<i class="fa-light fa-circle-check" aria-hidden="true"></i> Téléchargé : ' + echappe(nom);
            annonce(titre + ' : fichier téléchargé, ' + nom + '.');
        } catch (erreur) {
            const statut = Number.parseInt(erreur.message, 10);

            note.classList.add('is-fail');
            note.innerHTML = '<i class="fa-light fa-triangle-exclamation" aria-hidden="true"></i> ' + echappe(Number.isNaN(statut)
                ? 'Connexion interrompue : le fichier n’a pas été téléchargé.'
                : messageErreur(statut));
            annonce(titre + ' : échec de l’export.');
        } finally {
            clearInterval(tick);
            ligneEl.classList.remove('is-running');
            ligneEl.removeAttribute('aria-busy');
            bouton.disabled = false;
            bouton.innerHTML = origine;
            barre.remove();
            cellule.appendChild(note);
            majBoutons();
        }
    }

    document.querySelectorAll('[data-export]').forEach((bouton) => {
        bouton.addEventListener('click', () => {
            const cle = bouton.dataset.export;
            const tr = ligne(cle);
            let url = bouton.dataset.url;
            let fichier = etat(cle).fichier || cle + '.xlsx';

            if (cle === 'cm-liste') {
                if (! moisInput.value) {
                    moisInput.focus();

                    return;
                }

                url += '?mois=' + encodeURIComponent(moisInput.value);
            }

            telecharger(tr, bouton, url, document.getElementById('ex-n-' + cle).textContent, fichier, tr.querySelector('.ex-poids--lourd, .ex-poids--moyen') !== null);
        });
    });

    function majBoutons() {
        const bouton = document.querySelector('[data-export="cm-liste"]');
        const ok = moisInput.value !== '';
        const raison = document.getElementById('ex-raison-cm-liste');

        if (! ligne('cm-liste').classList.contains('is-running')) {
            bouton.disabled = ! ok;
        }

        raison.hidden = ok;
        moisInput.toggleAttribute('aria-invalid', ! ok);
        majRecap('cm-liste');
    }

    moisInput.addEventListener('input', majBoutons);

    /* ---------- « Heures d'un client » : critères dans la ligne dépliée ---------- */

    const ouvreur = document.getElementById('ex-ouvrir-heures-client');
    const valider = document.getElementById('ex-panneau-valider');
    const formulaire = document.getElementById('ex-form-heures-client');

    function majPanneau() {
        const ok = clientSelect.value !== '';

        valider.disabled = ! ok;
        document.getElementById('ex-raison-heures-client').hidden = ok;
        majRecap('heures-client');
    }

    async function chargerContrats() {
        const id = clientSelect.value;
        const aide = document.getElementById('ex-aide-contrat');

        contratSelect.innerHTML = '<option value="">Tous</option>';
        contratSelect.disabled = true;

        if (! id) {
            aide.textContent = 'Choisissez d’abord un client.';
            majPanneau();

            return;
        }

        aide.textContent = 'Chargement des contrats…';

        try {
            const reponse = await fetch(page.dataset.urlContratsClient.replace('__CLIENT__', id), {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });

            if (! reponse.ok) {
                throw new Error(String(reponse.status));
            }

            // Réponse arrivée après un changement de client : ignorée.
            if (clientSelect.value !== id) {
                return;
            }

            const contrats = await reponse.json();
            contratSelect.insertAdjacentHTML('beforeend', '<option value="hors-contrat">Hors contrat</option>');
            contrats.forEach((contrat) => {
                contratSelect.insertAdjacentHTML('beforeend',
                    '<option value="' + contrat.id + '">' + echappe(contrat.libelle + (contrat.termine ? ' (terminé)' : '')) + '</option>');
            });
            contratSelect.disabled = false;
            aide.textContent = 'Facultatif : un contrat, « Hors contrat » ou tous.';
        } catch (erreur) {
            aide.textContent = 'Les contrats n’ont pas pu être chargés ; l’export portera sur tous les contrats.';
        }

        majPanneau();
    }

    clientSelect.addEventListener('change', chargerContrats);
    formulaire.addEventListener('input', (e) => {
        if (e.target !== clientSelect) {
            majPanneau();
        }
    });

    // « Exporter… » de la ligne : ouvre le détail et place le focus sur le premier critère.
    ouvreur.addEventListener('click', () => {
        const tr = ligne('heures-client');

        if (tr.classList.contains('is-running')) {
            return;
        }

        lignes.filter((autre) => autre !== tr).forEach((autre) => definirOuvert(autre, false));
        definirOuvert(tr, true);
        setTimeout(() => clientSelect.focus(), 300);
    });

    formulaire.addEventListener('submit', (e) => {
        e.preventDefault();

        if (! clientSelect.value) {
            clientSelect.focus();

            return;
        }

        const parametres = new URLSearchParams();
        const ajoute = (nom, id) => {
            if (valeur(id)) {
                parametres.set(nom, valeur(id));
            }
        };

        ajoute('contrat_maintenance_id', 'ex-hc-contrat');
        ajoute('date_demande_du', 'ex-hc-dem-du');
        ajoute('date_demande_au', 'ex-hc-dem-au');
        ajoute('date_intervention_du', 'ex-hc-int-du');
        ajoute('date_intervention_au', 'ex-hc-int-au');

        const url = page.dataset.urlHeuresClient.replace('__CLIENT__', clientSelect.value)
            + (parametres.toString() ? '?' + parametres.toString() : '');

        telecharger(ligne('heures-client'), ouvreur, url, 'Heures d’un client', etat('heures-client').fichier, false);
    });

    majBoutons();
    majPanneau();

    // Arrivée depuis la fiche d'un client (?client=ID) : détail ouvert, contrats chargés.
    if (page.dataset.clientPreselectionne && clientSelect.value) {
        definirOuvert(ligne('heures-client'), true);
        chargerContrats();
    }
})();
