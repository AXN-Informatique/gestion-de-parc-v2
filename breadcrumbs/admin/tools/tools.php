<?php

declare(strict_types=1);

use Diglactic\Breadcrumbs\Breadcrumbs;
use Diglactic\Breadcrumbs\Generator as BreadcrumbTrail;

Breadcrumbs::for('admin.tools', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.dashboard');
    $trail->push(trans('navigation.tools'));
});
