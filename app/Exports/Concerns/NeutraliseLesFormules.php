<?php

declare(strict_types=1);

namespace App\Exports\Concerns;

use Override;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

/**
 * Empêche le tableur d'interpréter une donnée comme une formule.
 *
 * Par défaut, PhpSpreadsheet écrit toute chaîne commençant par « = » en tant que
 * formule. Des raisons sociales réelles commencent par « == » (marquage interne
 * du type « == ARRETE == … »), ce qui fait échouer la génération du fichier —
 * et, plus largement, une donnée saisie par un tiers ne doit jamais devenir une
 * formule exécutée à l'ouverture du fichier (injection de formule).
 *
 * À utiliser avec `extends Maatwebsite\Excel\DefaultValueBinder` et
 * `implements WithCustomValueBinder` sur la classe d'export : la bibliothèque
 * utilise l'export lui-même comme lieur de valeurs.
 */
trait NeutraliseLesFormules
{
    #[Override]
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (\is_string($value) && str_starts_with($value, '=')) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
