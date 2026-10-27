<?php

declare(strict_types=1);

use Diglactic\Breadcrumbs\Breadcrumbs;
use Diglactic\Breadcrumbs\Generator as BreadcrumbTrail;

// Profil — onglet Notifications
Breadcrumbs::for('admin.profile.notifications.edit', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.profile.edit');
    $trail->push(
        trans('user-notifications::user-notifications.preferences.tab_label'),
        route('admin.profile.notifications.edit')
    );
});
