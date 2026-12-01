<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TypeParametreSimple;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Éditeurs de logiciels (legacy `t00_liste`, famille `editeur_logiciel`).
 */
class EditeurLogiciel extends ParametreSimple
{
    public static function type(): TypeParametreSimple
    {
        return TypeParametreSimple::EditeurLogiciel;
    }

    /**
     * Logiciels de cet éditeur (legacy `t08_logiciel.id_editeur_fk`).
     */
    public function logiciels(): HasMany
    {
        return $this->hasMany(Logiciel::class, 'editeur_id');
    }
}
