<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Mode d'envoi du suivi mensuel d'un contrat de maintenance
 * (legacy `t90_contrat_maintenance.mode_envoi`).
 *
 * Deux valeurs seulement, figées en dur dans le formulaire legacy
 * (`contrat_maintenance.php`), où le `<select>` correspondant est commenté /
 * désactivé : la fonctionnalité n'est plus pilotable par l'interface, mais la
 * colonne reste alimentée en base. Pas de table de référence donc — un enum PHP
 * suffit, et contraint mieux que l'entier libre du legacy.
 *
 * Même patron que TypeParametreSimple pour `libelle()`, mais enum simple :
 * aucune table de paramètre n'est concernée, donc pas de `references()`.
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
