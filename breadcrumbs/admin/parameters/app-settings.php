<?php

declare(strict_types=1);

use Diglactic\Breadcrumbs\Breadcrumbs;
use Diglactic\Breadcrumbs\Generator as BreadcrumbTrail;

// Réglages application - Coordonnées
Breadcrumbs::for('admin.parameters.app-settings.coordonnees.edit', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.parameters');
    $trail->push(trans('navigation.app-settings'), route('admin.parameters.app-settings.index'));
    $trail->push('Coordonnées');
});

// Réglages application - Contacts
Breadcrumbs::for('admin.parameters.app-settings.contacts.edit', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.parameters');
    $trail->push(trans('navigation.app-settings'), route('admin.parameters.app-settings.index'));
    $trail->push('Contacts');
});

// Réglages application - Informations société
Breadcrumbs::for('admin.parameters.app-settings.informations-societe.edit', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.parameters');
    $trail->push(trans('navigation.app-settings'), route('admin.parameters.app-settings.index'));
    $trail->push('Informations société');
});

// Réglages application - Interface d'administration
Breadcrumbs::for('admin.parameters.app-settings.administration-interface.edit', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.parameters');
    $trail->push(trans('navigation.app-settings'), route('admin.parameters.app-settings.index'));
    $trail->push('Interface d’administration');
});

// Réglages application - Gestion de parc
Breadcrumbs::for('admin.parameters.app-settings.gestion-parc.edit', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.parameters');
    $trail->push(trans('navigation.app-settings'), route('admin.parameters.app-settings.index'));
    $trail->push('Gestion de parc');
});
