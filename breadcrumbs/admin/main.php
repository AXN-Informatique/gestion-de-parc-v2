<?php

declare(strict_types=1);

/*
 * Définitions des breadcrumbs pour la section administration.
 */

use Diglactic\Breadcrumbs\Breadcrumbs;
use Diglactic\Breadcrumbs\Generator as BreadcrumbTrail;

Breadcrumbs::for('admin.dashboard', function (BreadcrumbTrail $trail): void {
    $trail->parent('home');
    $trail->push(trans('navigation.admin'), route('admin.dashboard'));
});

require __DIR__.'/profile.php';

require __DIR__.'/clients.php';

require __DIR__.'/exports.php';

require __DIR__.'/parameters/parameters.php';

require __DIR__.'/tools/tools.php';
