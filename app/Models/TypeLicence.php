<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TypeParametreSimple;

/**
 * Types de licences (legacy `t00_liste`, famille `type_licence`).
 */
class TypeLicence extends ParametreSimple
{
    public static function type(): TypeParametreSimple
    {
        return TypeParametreSimple::TypeLicence;
    }
}
