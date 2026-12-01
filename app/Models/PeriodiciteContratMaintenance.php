<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TypeParametreSimple;

/**
 * Périodicités de contrats de maintenance (legacy `t00_liste`, famille `periode_contrat_maintenance`).
 */
class PeriodiciteContratMaintenance extends ParametreSimple
{
    public static function type(): TypeParametreSimple
    {
        return TypeParametreSimple::PeriodiciteContratMaintenance;
    }
}
