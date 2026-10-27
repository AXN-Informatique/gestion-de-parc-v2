<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\ReferentielArchivable;
use Axn\EloquentAuthorable\AuthorableTrait;
use Illuminate\Auth\SessionGuard;
use Illuminate\Database\Eloquent\Model;

/**
 * Classe de base des tables du référentiel « gestion de parc ».
 *
 * Mutualise le comportement transverse constaté dans le legacy :
 *  - RT-4 : chaque table portait un indicateur d'activité (legacy `tXX_actif`,
 *    `int NOT NULL DEFAULT 1`, jamais autre chose que 0/1 en données), utilisé
 *    comme mécanisme de dépréciation douce. Les huit tables du référentiel ont
 *    depuis basculé sur l'archivage (`deleted_at`) : le mécanisme est fourni ici
 *    à toutes les sous-classes par App\Models\Concerns\ReferentielArchivable,
 *    qui redéfinit cet indicateur en accesseur calculé et porte les scopes
 *    `actifs()` et `actifsOuCourant()`.
 *  - RT-4d : un item désactivé disparaît des listes de saisie SAUF s'il est la
 *    valeur actuellement enregistrée sur la fiche consultée
 *    (clt_poste_frm.php:342, :492, :524, :569 ; clt_poste_ecran_frm.php:122).
 *
 * Décision D6 : ajout des timestamps et des colonnes d'auteur, absentes du
 * legacy (aucune règle métier ne dépendait de leur absence).
 */
abstract class ModeleReferentiel extends Model
{
    use AuthorableTrait;
    use ReferentielArchivable;

    /**
     * Libellé affichable de l'item, tel que le legacy le composait.
     */
    abstract public function libelleComplet(): string;

    /**
     * Résout le garde d'authentification à chaque appel.
     *
     * axn/laravel-eloquent-authorable met en cache l'instance du garde dans une
     * variable statique de méthode : celle-ci survit à la reconstruction du
     * conteneur applicatif (notamment entre deux tests), ce qui conduit à écrire
     * l'identifiant d'un utilisateur qui n'existe plus. On neutralise ce cache.
     */
    protected function getAuthInstance(): ?SessionGuard
    {
        $guard = app('auth')->guard($this->getGuardName());

        return $guard instanceof SessionGuard ? $guard : null;
    }
}
