<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Mode d'envoi du suivi mensuel d'un contrat de maintenance
 * (legacy `t90_contrat_maintenance.mode_envoi`).
 *
 * Deux valeurs figées dans le formulaire legacy, dont le `<select>` est désactivé :
 * la colonne reste alimentée, mais plus pilotable. Enum PHP plutôt que table de
 * référence (même patron que TypeParametreSimple, sans `references()`).
 */
enum ModeEnvoiCompteRendu: int
{
    case LienMail = 1;
    case PieceJointe = 2;

    /**
     * Libellé affichable du mode d'envoi.
     */
    public function libelle(): string
    {
        return match ($this) {
            self::LienMail => 'Lien mail',
            self::PieceJointe => 'Pièce jointe',
        };
    }

    /**
     * Liste des modes pour un `<select>` : valeur => libellé.
     *
     * @return array<int, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->libelle();
        }

        return $options;
    }
}
