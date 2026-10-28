<?php

declare(strict_types=1);

namespace App\Enums;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Thèmes d'interface du back-office, au choix de chaque utilisateur
 * (`users.admin_theme`, `NULL` = Horizon).
 *
 * Les valeurs sont les clés `[data-theme="…"]` de
 * resources/sass/admin/horizon/_themes.scss : toute valeur ajoutée ici doit
 * l'être là-bas (et inversement).
 *
 * Aucun cast Eloquent sur la colonne : un cast d'enum lève une exception sur une
 * valeur inconnue, alors qu'un thème retiré plus tard ne doit pas casser les
 * pages de ses anciens utilisateurs. Passer par {@see self::fromStored()} ou
 * {@see self::forUser()}, qui retombent sur Horizon.
 */
enum AdminTheme: string
{
    case Horizon = 'horizon';
    case Ardoise = 'ardoise';
    case Papier = 'papier';
    case Nuit = 'nuit';
    case Contraste = 'contraste';
    case Prune = 'prune';

    /**
     * Thème appliqué sans choix (invité, valeur absente ou inconnue).
     */
    public static function default(): self
    {
        return self::Horizon;
    }

    /**
     * Thème correspondant à une valeur de base, Horizon si absente ou inconnue.
     */
    public static function fromStored(?string $value): self
    {
        return $value === null ? self::default() : (self::tryFrom($value) ?? self::default());
    }

    /**
     * Thème d'un utilisateur ; Horizon pour un invité ou un compte sans colonne `admin_theme`.
     */
    public static function forUser(?Authenticatable $user): self
    {
        if (! $user instanceof Model) {
            return self::default();
        }

        $stored = $user->getAttribute('admin_theme');

        return self::fromStored(\is_string($stored) ? $stored : null);
    }

    /**
     * Libellé affichable du thème.
     */
    public function libelle(): string
    {
        return match ($this) {
            self::Horizon => 'Horizon',
            self::Ardoise => 'Ardoise',
            self::Papier => 'Papier',
            self::Nuit => 'Nuit',
            self::Contraste => 'Contraste',
            self::Prune => 'Prune',
        };
    }

    /**
     * Mode de couleur Bootstrap (`data-bs-theme`) du thème.
     */
    public function colorMode(): string
    {
        return $this === self::Nuit ? 'dark' : 'light';
    }

    /**
     * Liste des thèmes pour un choix : valeur => libellé.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $theme) {
            $options[$theme->value] = $theme->libelle();
        }

        return $options;
    }
}
