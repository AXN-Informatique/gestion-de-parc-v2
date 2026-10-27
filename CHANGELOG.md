Changelog
=========

UNRELEASED
----------

### Modifications

- Suppression du module Pages (`axn/laravel-editorial-pages`) et de tout ce qui n'existait que pour lui : front public, menus (`axn/laravel-menus`), champs SEO, tags, formulaire de contact, destinataires d'e-mails, sitemap et Purify ; la racine `/` redirige désormais vers l'administration.


Reference
---------

Voici des indications pour savoir comment le numéro de version doit évoluer.

_Ces indiciations ne sont valables **qu'après la première version 1.0.0**_

En suivant semver x.y.z (représentants des numéros) ; selon le type de tâche c'est le numéro en gras **n** qui change.

C'est donc le type de tâche réalisé qui pilote le numéro de version.
D'où l'importance de catégoriser les tâches.

### Fonctionnalités -> x.**y**.z

- ...
- ...

### Améliorations -> x.**y**.z

- ...
- ...

### Modifications -> x.y.**z**

- ...
- ...

### Corrections -> x.y.**z**

- ...
- ...

### Modifications internes -> x.y.**z**

- ...
- ...

Pour le **x** c'est une refonte complète du site, par exemple passage d'un site librairie AXN en Laravel.
Ou un client qui change de prestataire et qu'on lui refait complètement son site.

Et souvenez-vous après 1.2.9 c'est pas forcement 1.3.0, cela peut être 1.2.10 ; mais ça tout le monde le sais maintenant.


0.0.1 (2015-06-18)
------------------

- first release
