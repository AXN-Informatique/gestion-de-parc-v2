<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TypeParametreSimple;

/**
 * Types de mémoire (legacy `t00_liste`, famille `type_memoire`).
 */
class TypeMemoire extends ParametreSimple
{
    public static function type(): TypeParametreSimple
    {
        return TypeParametreSimple::TypeMemoire;
    }
}
