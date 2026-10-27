Laravel 13 chez AXN
===================

Ce dépôt met en place Laravel 13 ainsi que différents paquets additionnels.

C'est une proposition de départ de nouveaux projets sous Laravel suite à nos précédentes expériences.


Pré-requis
----------

* PHP 8.4.*
* [Composer](https://getcomposer.org/)
* [Node.js](http://nodejs.org/) >= 22
* [Docker Local Server](https://github.com/AXN-Informatique/docker-local-servers)


Installation
------------

1. Cloner ce projet en local
```sh
cd ~/www
git clone git@github.com:AXN-Informatique/gestion-parc-v2.git
```
2. Créer et renseigner le fichier d'environnement `.env` en prenant exemple sur `.env.example`
3. Ajouter au fichier hosts de windows le virtual host `127.0.0.1 gestion-parc-v2.local` et lancer l'application `d-run gestion-parc-v2`
4. Créer une base de données (gestion-parc-v2)
5. Lancer la commande `docker compose exec app composer install` pour installer les dépendances PHP
6. Lancer la commande `docker compose exec app php artisan key:generate` pour générer une clé de cryptage
7. Lancer la commande `docker compose exec app php artisan glide:key-generate` pour générer une clé de signature des URL des images
8. Lancer la commande `docker compose exec app php artisan migrate` pour créer les tables dans la base de données
9. Lancer la commande `docker compose exec app npm install` pour installer les paquets Node.js
10. Lancer la commande `docker compose exec app npm run dev` pour exécuter les tâches Webpack
11. Se rendre sur l'URL définie dans votre vhost (gestion-parc-v2.local)
12. Boire un café


Mise à jour
-----------

Lorsque vous revenez sur le projet en cours de développement, veuillez suivre les étapes suivantes :

1. Mettre à jour votre dépôt Git local
2. Lancer la commande `docker compose exec app composer install`
3. Lancer la commande `docker compose exec app npm install`
4. Lancer la commande `docker compose exec app npm run dev`
5. Lancer la commande `docker compose exec app php artisan migrate`
6. Si ce n'est déjà fait, ajuster les fichiers suivants :
    - `.env.example` selon ce projet, comme "APP_NAME", "APP_URL" et "DB_DATABASE", etc.
    - `.composer.json` selon ce projet, en particulier "name" et "description"
    - `readme.md` (ce fichier), notamment les références au dépot de base comme l'entête (le nom du projet et sa description, etc.)


Développement local
-------------------

### Rechargement automatique du navigateur

#### Installation

Si ce n'est pas déjà fait :

1. Installer les packages nécessaires avec la commande :
    - `docker compose exec app npm i laravel-mix-blade-reload –-save-dev`
2. Configurer Laravel Mix dans le fichier `webpack.mix.js` :

```js
/* Auto refresh Browser (npm run hot)
-----------------------------------------------------------------------------*/

if (process.env.AUTO_REFRESH_BROWSER == 'true') {
    require('laravel-mix-blade-reload')
    mix.bladeReload();

    mix.options({
        hmrOptions: {
            host: `wds.${process.env.APP_HOST}`,
            port: 443,
            https: true,
        },
    });
}
```
3. Ajouter dans le fichier hosts de windows le virtual host dédié `127.0.0.1 wds.gestion-parc-v2.local`
4. Configurer la variable `AUTO_REFRESH_BROWSER` à *true* dans le fichier `.env`

#### Utilisation

1. Lancer la commande `docker compose exec app npm run hot`
2. Aller sur l'URL de l'appli
3. Modifier vos fichiers (CSS, JS, Blade)... le contenu doit se réactualiser dans le navigateur

En cas de problème :

- Vérifier que l'hôte wds est bien crée (fichier hosts windows)
- Vérifier que le certificat pour wds est reconnu par le navigateur (aller sur l'url du wds et accepter le certificat)
Si c'est pas wds.gestion-parc-v2.local

### Webfonts

Privilégier l'utilisation de [fontsource](https://fontsource.org/docs/getting-started)

1. installer la police (ex : `docker compose exec app npm install @fontsource/open-sans --save-dev`)
2. configurer le fichier [fonts.scss](https://github.com/AXN-Informatique/gestion-parc-v2/blob/main/resources/sass/app/base/_fonts.scss)
3. configurger le fichier [variables.scss](https://github.com/AXN-Informatique/gestion-parc-v2/blob/main/resources/sass/app/abstracts/_variables.scss)

:bulb: Un fichier de prévisualisation des polices est accessible dans l'url via /fonts-preview (`/resources/views/kitchen/fonts.blade.php`)


Outils pour tester/fixer la qualité du code
-------------------------------------------

### [Laravel Pint](https://laravel.com/docs/10.x/pint)

Lancer la commande pour tester : `docker compose exec app php ./vendor/bin/pint --test`

Pour avoir des détails : `docker compose exec app php ./vendor/bin/pint --test -v`

Si c'est ok vous pouvez fixer :  `docker compose exec app php ./vendor/bin/pint`

### [Rector](https://getrector.org/)

Lancer la commande : `docker compose exec app php ./vendor/bin/rector process --dry-run`

Fichier de configuration : `rector.php`

Si c'est ok vous pouvez fixer :  `docker compose exec app php ./vendor/bin/rector process`

Tests
-----

### [Pest 5](https://pestphp.com/) / PHPUnit 13

Prérequis : créer une fois la base de test MySQL.

```sql
CREATE DATABASE `gestion-parc-v2_testing` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Lancer la suite : `docker compose exec app composer test`

Autres commandes :

- `composer test:unit` / `composer test:feature` — un seul testsuite
- `composer test:parallel` — exécution en parallèle
- `composer test:coverage` — couverture de code
- `php artisan test --compact --filter=nomDuTest` — filtrer un test

Fichier de configuration : `phpunit.xml` (la configuration de la base de test y est
définie, pas dans `.env`). Configuration Pest : `tests/Pest.php`.

Note : `nunomaduro/phpinsights` a été retiré du projet, il bloquait la montée en
PHPUnit 13 (dépendance `cmgmyr/phploc` plafonnée à `php-file-iterator ^6`).


Optimisation du CSS
-------------------

### [PurgeCSS](https://purgecss.com/)

PurgeCSS supprime automatiquement le CSS inutilisé.
On utilise la version 6 car la 7 n'est pas compatible avec module.exports

Commandes pour purger le CSS :

* front + admin : `docker compose exec app npm run purgecss`
* front : `docker compose exec app npm run purgecss-front`
* admin : `docker compose exec app npm run purgecss-admin`

Configuration : `purgecss.config.js`

* Options :
    * Activer ou non la purge pour le css front : `purge_front` (defaut = true)
    * Activer ou non la purge pour le css admin : `purge_admin` (defaut = false)
    * Activer ou non le mode debug : `debug` (defaut = false)
* Réglages : 
    * Source des fichiers HTML, JS, ... à analyser : `content`
    * Source des fichiers CSS à purger : `css`
    * Fichier CSS de sortie : `output`

**Les 2 commandes sont lancées en même temps que  `npm run dev` et `npm run prod` (`package.json`).**