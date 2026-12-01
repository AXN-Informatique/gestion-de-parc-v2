<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TypeParametreSimple;

/**
 * États de contrats de maintenance (legacy `t00_liste`, famille `etat_contrat_maintenance`).
 */
class EtatContratMaintenance extends ParametreSimple
{
    public static function type(): TypeParametreSimple
    {
        return TypeParametreSimple::EtatContratMaintenance;
    }
}
