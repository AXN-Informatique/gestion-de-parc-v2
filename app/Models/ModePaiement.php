<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TypeParametreSimple;

/**
 * Modes de paiement des contrats de maintenance (legacy `t00_liste`, famille `type_facturation`).
 */
class ModePaiement extends ParametreSimple
{
    public static function type(): TypeParametreSimple
    {
        return TypeParametreSimple::ModePaiement;
    }
}
