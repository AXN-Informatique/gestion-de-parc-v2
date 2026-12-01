<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TypeParametreSimple;

/**
 * Protocoles réseau (legacy `t00_liste`, famille `Protocole`).
 */
class Protocole extends ParametreSimple
{
    public static function type(): TypeParametreSimple
    {
        return TypeParametreSimple::Protocole;
    }
}
