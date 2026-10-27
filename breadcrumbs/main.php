<?php

declare(strict_types=1);

use Diglactic\Breadcrumbs\Breadcrumbs;
use Diglactic\Breadcrumbs\Generator as BreadcrumbTrail;

/*
 * Pour la page d'accueil de l'application/site.
 *
 */
Breadcrumbs::for('home', function (BreadcrumbTrail $trail): void {
    $trail->push(config('app.name'), route('home'));
    // $trail->push(trans('navigation.home'), route('home'));
});

/*
 * Définitions des breadcrumbs pour l'application.
 *
 * (dans des fichiers séparés pour organiser)
 */
include __DIR__.'/app/main.php';

/*
 * Définitions des breadcrumbs pour la section administration.
 *
 * (dans des fichiers séparés pour organiser)
 */
include __DIR__.'/admin/main.php';

/*
 * Ajout automatique du numéro de page pour les listes paginées avec
 * la query string "page" (ie. request('page').
 *
 * Attention, si vous paginez une liste avec une autre valeur
 * de query string que "page" cela ne fonctionnera pas.
 *
 * Pire, si vous utilisez l'argument de query string "page"
 * pour autre chose que la pagination vous aurez
 * un breadcrumb inattendu qui sera affiché.
 */
Breadcrumbs::after(function (BreadcrumbTrail $trail): void {
    $page = (int) request()->query('page', 1);

    if ($page > 1) {
        $trail->push(__('misc.page_n', ['number' => $page]));
    }
});
