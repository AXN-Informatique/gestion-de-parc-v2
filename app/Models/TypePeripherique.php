<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TypeParametreSimple;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Types de périphériques (legacy `t00_liste`, famille `type_peripherique`).
 */
class TypePeripherique extends ParametreSimple
{
    public static function type(): TypeParametreSimple
    {
        return TypeParametreSimple::TypePeripherique;
    }

    /**
     * Périphériques de ce type (legacy `t13_peripherique.id_type_peripherique_fk`).
     */
    public function peripheriques(): HasMany
    {
        return $this->hasMany(Peripherique::class, 'type_id');
    }
}
