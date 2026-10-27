<?php

declare(strict_types=1);

use Diglactic\Breadcrumbs\Breadcrumbs;
use Diglactic\Breadcrumbs\Generator as BreadcrumbTrail;

Breadcrumbs::for('admin.parameters', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.dashboard');
    $trail->push(trans('navigation.parameters'));
});

require __DIR__.'/app-settings.php';

require __DIR__.'/referentiel.php';
