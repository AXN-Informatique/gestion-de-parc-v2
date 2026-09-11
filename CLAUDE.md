# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Le projet

Extranet AXN de **gestion de parc informatique** : les intervenants AXN et les clients y gèrent postes, imprimantes, logiciels, éléments réseau/télécom, contrats de maintenance et interventions. Application PHP procédurale legacy (racine web = `www/`), **antérieure à la stack Laravel** qui est la référence AXN sur les projets récents. Ne pas essayer d'y plaquer des conventions Laravel (routing, Eloquent, Blade, PSR-4…) : suivre le style existant du fichier édité pour rester cohérent avec le reste de la page.

Il n'y a ni `composer.json`, ni build front, ni suite de tests automatisée dans ce dépôt — aucune commande de build/lint/test à lancer.

## Particularités techniques à connaître avant de toucher au code

- **Balises courtes `<?`** utilisées partout au lieu de `<?php` (`php_value short_open_tag 1` requis côté serveur/éditeur).
- **Encodage `windows-1252` / `iso-8859-1`** (voir les `Content-Type` et `<meta charset>` dans `inc/haut.php`) — ne jamais re-encoder un fichier en UTF-8, même si l'éditeur le propose. **Un outil d'édition qui relit/réécrit le fichier en supposant de l'UTF-8 corrompt silencieusement et irréversiblement tout caractère accentué** (remplacé par `�`, U+FFFD, sans retour possible en arrière) — même sur une modification d'une seule ligne, tout le fichier repart en UTF-8. Vérifier `file <fichier>` avant/après toute modification (doit rester `ISO-8859 text`, jamais `UTF-8 text`) ; pour une modification ciblée, préférer `sed -i` avec `LC_ALL=C` (traite le fichier comme des octets bruts) plutôt qu'un outil qui décode/réencode le texte. En cas de doute après coup : `git diff` sur le fichier ne doit montrer QUE les lignes réellement voulues — toute ligne accentuée qui apparaît en diff sans rapport avec le changement est le signe d'une corruption, à restaurer immédiatement (`git checkout -- <fichier>`) avant de recommencer.
- Certains fichiers utilisent encore l'ancienne extension **`ext/mysql`** (`mysql_query`, `mysql_fetch_array`, `mysql_connect`…), dépréciée puis supprimée en PHP natif — signe que ces pages tournent sur un environnement compatible ancien ou pas encore migrées. Ne pas mélanger avec une autre API DB dans le même fichier ; migrer une page vers `mysqli`/PDO est un changement d'ampleur à traiter à part, pas en passant.
- `inc/config.php` contient un shim manuel de `magic_quotes_gpc` (fonction `addslashes_deep` appliquée à `$_POST`) et désactive `E_NOTICE`/`E_WARNING`/`E_DEPRECATED`. En tenir compte avant d'ajouter de l'échappement supplémentaire (risque de double `addslashes`).

## Architecture

### Layout des pages
Chaque page est un fichier PHP à la racine de `www/` (`clt_poste_lst.php`, `clt_tache.php`, `procedure.php`…). Le pattern commun est :
```php
$CST_PageTitle = "...";
include "inc/haut.php";   // ouvre le <html>, session, menu, droits
// contenu de la page
include "inc/bas.php";    // ferme le layout
```
`inc/haut.php` inclut lui-même `inc/config.php` → `inc/connexion.php` → `inc/restrictions.php`, puis `inc/permissions.php`, avant d'afficher le menu (qui varie selon le profil connecté).

### Authentification et session
Deux types d'identité, portés par `$_SESSION` :
- **Intervenant AXN** (table `t98_intervenant`) → `$_SESSION["LogProfil"] = "ADM"`.
- **Client** (table `t01_client`), en utilisateur simple (`app_login`) ou admin client (`app_login_adm`) → `$_SESSION["Log_ClientADM"]` à 0 ou 1.

La logique de connexion/déconnexion est dans `inc/connexion.php` (`Connexion_axn()`, `Connexion_clt()`, `deconnexion()`, `connexion_axn_client()` pour qu'un intervenant AXN se connecte "en tant que" un client).

### Permissions et rôles
`inc/permissions.php` définit deux tableaux :
- `$roles` : niveau numérique par profil (**1 = le plus privilégié**, Super-Administrateur, jusqu'à 4 = Utilisateur-Client).
- `$permissions` : niveau minimum requis par route (nom de fichier sans `.php`). Une route absente de ce tableau n'est accessible qu'au niveau 1.

Le contrôle est fait dans `inc/haut.php` par regex sur `REQUEST_URI` puis comparaison à `$_SESSION['role']`, avant tout affichage. `inc/restrictions.php` ajoute un contrôle complémentaire par ticket/poste : un client ne peut consulter que les fiches liées à son propre `id_client_fk`.

### Accès aux données
Pas d'ORM. Les noms de tables physiques (`t01_client`, `t03_poste`, `t16_procedure`, …) sont centralisés dans `inc/config.php` sous deux formes équivalentes utilisées dans tout le code : variables `$Tbl*` (ex. `$TblPoste`) et constantes `TblXxx` (ex. `TblPoste`). Toujours réutiliser ces variables/constantes plutôt que d'écrire le nom de table en dur.

Connexion DB dans `inc/connect.php` (non versionné — modèle dans `inc/connect.php.dist`), avec deux profils serveur (`LOC` en local, OVH en prod via SSL).

### Chiffrement
`inc/fonctions_encrypter.php` expose `encrypt()`/`decrypt()`, wrapper autour de `class/encrypter/Encrypter.php`. Utilisé pour les mots de passe client et, depuis le ticket #18541, pour certains champs saisis côté formulaire poste/utilisateur — vérifier si un champ concerné doit passer par ces fonctions avant toute modification des formulaires clients.

### Fichiers joints
Trois répertoires de stockage à la racine de `www/`, non versionnés (contenu client) mais leur présence est requise : `_procedure_fichier/`, `_demande_intervention_fichier/`, `_intervention_fichier/`.

### Bibliothèques vendues (non composer)
`class/html2pdf/`, `class/parsedown/`, `class/excel/`, `class/pdf/` sont des libs tierces copiées directement dans le dépôt — les traiter comme du code externe, ne pas les modifier sauf nécessité avérée.

### Front-end
Pas de build. jQuery 3.6 et Select2 sont chargés en CDN dans `inc/haut.php`, complétés par `www/inc/script.js` et `www/css/main.css`.

## Gitflow et livraison

Dépôt en Gitflow classique (`develop`/`master`, tags SemVer type `2.0.25`). Le fichier `version` à la racine porte la version courante ; `CHANGELOG.md` suit un format proche de Keep a Changelog avec référence aux tickets Redmine (`\#20481 - ...`). Les skills `sly37:gitflow-tasks` (`/gts`, `/gtf`, `/gtm`, `/gtd`, `/gtsw`) pilotent l'ouverture de branche, le commit/push, la fusion et le déploiement — les utiliser plutôt que de reproduire ces étapes à la main.
