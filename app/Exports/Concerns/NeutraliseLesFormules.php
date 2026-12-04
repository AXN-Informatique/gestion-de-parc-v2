<?php

declare(strict_types=1);

namespace App\Exports\Concerns;

use Override;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

/**
 * Empêche le tableur d'interpréter une donnée comme une formule.
 *
 * PhpSpreadsheet écrit toute chaîne commençant par « = » en formule : des raisons sociales
 * réelles commencent par « == » (« == ARRETE == … »), ce qui fait échouer la génération, et une
 * donnée saisie par un tiers ne doit jamais devenir une formule (injection de formule).
 *
 * À utiliser avec `extends Maatwebsite\Excel\DefaultValueBinder` et `implements WithCustomValueBinder`.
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
