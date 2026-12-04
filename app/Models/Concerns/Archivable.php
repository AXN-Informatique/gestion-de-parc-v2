<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Axn\Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * Dépréciation douce d'un enregistrement par archivage (« soft delete »).
 *
 * Remplace l'indicateur `actif` du legacy (RT-4, `tXX_actif int NOT NULL
 * DEFAULT 1`) par la colonne `deleted_at` : c'est le pattern « archivable » du
 * générateur de CRUD AXN, qui documente `archivable` et `activatable` comme deux
 * mécanismes exclusifs l'un de l'autre.
 *
 * Partagé par les modèles autonomes du domaine « Clients & annuaire » (Client,
 * Service, Site, Utilisateur…) et par App\Models\ModeleReferentiel, dont toutes
 * les sous-classes du référentiel héritent.
 */
trait Archivable
{
    use SoftDeletes;

    /**
     * Indicateur d'activité, désormais calculé et en lecture seule.
     *
     * Conservé pour les appelants hors écrans de gestion — listes de saisie,
     * badges d'affichage, gardes des policies — qui raisonnent en « actif /
     * inactif » sans avoir à connaître le mécanisme d'archivage.
     *
     * @return Attribute<bool, never>
     */
    protected function actif(): Attribute
    {
        return Attribute::get(fn (): bool => $this->deleted_at === null);
    }

    /**
     * Enregistrements actifs uniquement — comportement des listes de saisie du
     * legacy.
     */
    #[Scope]
    protected function actifs(Builder $query): void
    {
        $query->withoutTrashed();
    }

    /**
     * Enregistrements actifs, plus la valeur courante même si elle est archivée
     * (RT-4d).
     *
     * Décision D16 : cette règle unique remplace la divergence legacy entre les
     * pages principales (qui filtraient sur l'actif) et les popups (qui ne
     * filtraient pas).
     *
     * Un tableau d'identifiants est accepté afin qu'un écran puisse construire en
     * une seule requête les options communes à plusieurs lignes déjà
     * sélectionnées (cases à cocher de rattachement, par exemple).
     *
     * @param  int|array<int, int|null>|null  $idCourant
     */
    #[Scope]
    protected function actifsOuCourant(Builder $query, int|array|null $idCourant): void
    {
        $query->withoutTrashedExcept(\is_array($idCourant)
            ? array_values(array_filter($idCourant))
            : $idCourant);
    }
}
