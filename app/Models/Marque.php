<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TypeParametreSimple;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Marques (legacy `t00_liste`, famille `Marque`).
 */
class Marque extends ParametreSimple
{
    public static function type(): TypeParametreSimple
    {
        return TypeParametreSimple::Marque;
    }

    /**
     * Modèles de postes de cette marque (legacy `t14_poste_modele.id_marque_fk`).
     */
    public function modelesPostes(): HasMany
    {
        return $this->hasMany(ModelePoste::class, 'marque_id');
    }

    /**
     * Modèles d'imprimantes de cette marque (legacy `t11_imprimante_modele.id_marque_imprimante_fk`).
     */
    public function modelesImprimantes(): HasMany
    {
        return $this->hasMany(ModeleImprimante::class, 'marque_id');
    }

    /**
     * Écrans de cette marque (legacy `t09_ecran.id_marque_ecran_fk`).
     */
    public function ecrans(): HasMany
    {
        return $this->hasMany(Ecran::class, 'marque_id');
    }

    /**
     * Périphériques de cette marque (legacy `t13_peripherique.id_marque_peripherique_fk`).
     */
    public function peripheriques(): HasMany
    {
        return $this->hasMany(Peripherique::class, 'marque_id');
    }
}
