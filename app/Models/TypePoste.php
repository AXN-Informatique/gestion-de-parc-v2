<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TypeParametreSimple;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Types de postes (legacy `t00_liste`, famille `type_poste`).
 */
class TypePoste extends ParametreSimple
{
    public static function type(): TypeParametreSimple
    {
        return TypeParametreSimple::TypePoste;
    }

    /**
     * Modèles de postes de ce type (legacy `t14_poste_modele.id_type_poste_fk`).
     */
    public function modelesPostes(): HasMany
    {
        return $this->hasMany(ModelePoste::class, 'type_poste_id');
    }

    /**
     * Inscription de ce type dans la liste blanche « écran obligatoire » (legacy `type_poste_avec_ecran.id_type_poste_fk`).
     */
    public function typesPostesAvecEcran(): HasMany
    {
        return $this->hasMany(TypePosteAvecEcran::class, 'type_poste_id');
    }
}
