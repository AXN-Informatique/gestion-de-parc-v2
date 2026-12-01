<?php

declare(strict_types=1);

namespace App\Console\Concerns;

use App\Enums\TypeParametreSimple;
use RuntimeException;

/**
 * Rattachement d'une colonne legacy `id_liste` (référence vers `t00_liste`) au
 * nouvel identifiant de l'élément, dans la table de son paramètre simple.
 *
 * Les tables de paramètres simples sont numérotées de 1 à N à l'import : seule
 * leur colonne `legacy_id` relie encore un élément à l'ancien `id_liste`.
 */
trait RattacheParametresSimples
{
    /**
     * Correspondances ancien `id_liste` => identifiant, par paramètre.
     *
     * @var array<string, array<int, int>>
     */
    private array $correspondancesParametres = [];

    /**
     * Expression SQL donnant l'identifiant de l'élément pour une colonne legacy,
     * à utiliser dans un INSERT ... SELECT exécuté sur la connexion `legacy`.
     */
    private function sqlIdParametre(TypeParametreSimple $type, string $colonneLegacy): string
    {
        $destination = (string) config('database.connections.mysql.database');

        return "(SELECT parametre.id FROM `{$destination}`.`{$type->table()}` AS parametre WHERE parametre.legacy_id = {$colonneLegacy})";
    }

    /**
     * Identifiant de l'élément pour un ancien `id_liste`, ou null s'il est vide.
     */
    private function idParametre(TypeParametreSimple $type, ?int $idLegacy): ?int
    {
        if ($idLegacy === null || $idLegacy === 0) {
            return null;
        }

        $this->correspondancesParametres[$type->value] ??= $type->modele()::correspondanceLegacy();

        return $this->correspondancesParametres[$type->value][$idLegacy]
            ?? throw new RuntimeException(\sprintf(
                'Élément legacy id_liste=%d introuvable dans `%s` : lancez d’abord referentiel:import.',
                $idLegacy,
                $type->table(),
            ));
    }
}
