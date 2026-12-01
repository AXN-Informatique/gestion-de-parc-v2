<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TypeParametreSimple;

/**
 * États des demandes d'intervention (legacy `t00_liste`, famille `Etat_tache`).
 */
class EtatTache extends ParametreSimple
{
    public static function type(): TypeParametreSimple
    {
        return TypeParametreSimple::EtatTache;
    }
}
