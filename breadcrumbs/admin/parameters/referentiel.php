<?php

declare(strict_types=1);

use App\Models\Liste;
use App\Models\Logiciel;
use App\Models\ModelePoste;
use App\Models\Processeur;
use Diglactic\Breadcrumbs\Breadcrumbs;
use Diglactic\Breadcrumbs\Generator as BreadcrumbTrail;
use Illuminate\Support\Str;

/*
 * Référentiel « gestion de parc » — transposition du menu « Paramètres » du
 * legacy gestion-de-parc.
 */

Breadcrumbs::for('admin.parameters.referentiel.listes.list', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.parameters');
    $trail->push('Listes', route('admin.parameters.referentiel.listes.list'));
});

Breadcrumbs::for('admin.parameters.referentiel.listes.archives', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.parameters.referentiel.listes.list');
    $trail->push(Str::ucfirst(trans('misc.archives')), route('admin.parameters.referentiel.listes.archives'));
});

Breadcrumbs::for('admin.parameters.referentiel.listes.replace', function (BreadcrumbTrail $trail, Liste $liste): void {
    $trail->parent('admin.parameters.referentiel.listes.archives');
    $trail->push('Remplacer et supprimer');
});

Breadcrumbs::for('admin.parameters.referentiel.processeurs.list', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.parameters');
    $trail->push('Processeurs', route('admin.parameters.referentiel.processeurs.list'));
});

Breadcrumbs::for('admin.parameters.referentiel.processeurs.archives', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.parameters.referentiel.processeurs.list');
    $trail->push(Str::ucfirst(trans('misc.archives')), route('admin.parameters.referentiel.processeurs.archives'));
});

Breadcrumbs::for('admin.parameters.referentiel.processeurs.replace', function (BreadcrumbTrail $trail, Processeur $processeur): void {
    $trail->parent('admin.parameters.referentiel.processeurs.archives');
    $trail->push('Remplacer et supprimer');
});

Breadcrumbs::for('admin.parameters.referentiel.logiciels.list', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.parameters');
    $trail->push('Logiciels', route('admin.parameters.referentiel.logiciels.list'));
});

Breadcrumbs::for('admin.parameters.referentiel.logiciels.archives', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.parameters.referentiel.logiciels.list');
    $trail->push(Str::ucfirst(trans('misc.archives')), route('admin.parameters.referentiel.logiciels.archives'));
});

Breadcrumbs::for('admin.parameters.referentiel.logiciels.replace', function (BreadcrumbTrail $trail, Logiciel $logiciel): void {
    $trail->parent('admin.parameters.referentiel.logiciels.archives');
    $trail->push('Remplacer et supprimer');
});

Breadcrumbs::for('admin.parameters.referentiel.modeles-postes.list', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.parameters');
    $trail->push('Modèles de postes', route('admin.parameters.referentiel.modeles-postes.list'));
});

Breadcrumbs::for('admin.parameters.referentiel.modeles-postes.archives', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.parameters.referentiel.modeles-postes.list');
    $trail->push(Str::ucfirst(trans('misc.archives')), route('admin.parameters.referentiel.modeles-postes.archives'));
});

Breadcrumbs::for('admin.parameters.referentiel.modeles-postes.replace', function (BreadcrumbTrail $trail, ModelePoste $modelePoste): void {
    $trail->parent('admin.parameters.referentiel.modeles-postes.archives');
    $trail->push('Remplacer et supprimer');
});

Breadcrumbs::for('admin.parameters.referentiel.types-postes-avec-ecran.list', function (BreadcrumbTrail $trail): void {
    $trail->parent('admin.parameters');
    $trail->push('Types de postes exigeant un écran', route('admin.parameters.referentiel.types-postes-avec-ecran.list'));
});
