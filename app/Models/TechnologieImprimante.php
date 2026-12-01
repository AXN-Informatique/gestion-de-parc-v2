<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TypeParametreSimple;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Technologies d'imprimantes (legacy `t00_liste`, famille `technologie_imprimante`).
 */
class TechnologieImprimante extends ParametreSimple
{
    public static function type(): TypeParametreSimple
    {
        return TypeParametreSimple::TechnologieImprimante;
    }

    /**
     * Modèles d'imprimantes de cette technologie (legacy `t11_imprimante_modele.id_technologie_imprimante_fk`).
     */
    public function modelesImprimantes(): HasMany
    {
        return $this->hasMany(ModeleImprimante::class, 'technologie_id');
    }
}
