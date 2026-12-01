<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TypeParametreSimple;

/**
 * Types de contrats de maintenance (legacy `t00_liste`, famille `type_contrat_maintenance`).
 */
class TypeContratMaintenance extends ParametreSimple
{
    public static function type(): TypeParametreSimple
    {
        return TypeParametreSimple::TypeContratMaintenance;
    }
}
