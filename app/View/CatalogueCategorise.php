<?php

declare(strict_types=1);

namespace App\View;

/**
 * Catalogue d'association découpé en catégories pour le sélecteur à étiquettes
 * de la fiche poste.
 *
 * Catégorie = ce qui précède le premier « - » du libellé (« Station d'accueil -
 * Dell » : catégorie « Station d'accueil »). Sans séparateur dans aucun libellé
 * (cartes réseau, utilisateurs…), pas de catégorisation ; sinon les libellés sans
 * séparateur vont sous {@see self::CATEGORIE_SANS_SEPARATEUR}.
 */
final class CatalogueCategorise
{
    public const string SEPARATEUR = ' - ';

    public const string CATEGORIE_SANS_SEPARATEUR = 'Autres';

    /**
     * @param  array<int|string, string>  $items  id => libellé complet
     * @return array{categorise: bool, categories: list<string>, entrees: list<array{id: string, categorie: string|null, libelle: string, complet: string}>}
     */
    public static function depuis(array $items): array
    {
        $entrees = [];

        foreach ($items as $id => $libelleComplet) {
            $libelleComplet = trim((string) $libelleComplet);
            $categorie = null;
            $libelle = $libelleComplet;

            if (str_contains($libelleComplet, self::SEPARATEUR)) {
                [$categorie, $libelle] = array_map(trim(...), explode(self::SEPARATEUR, $libelleComplet, 2));
            }

            $entrees[] = [
                'id' => (string) $id,
                'categorie' => $categorie !== '' ? $categorie : null,
                'libelle' => $libelle !== '' ? $libelle : $libelleComplet,
                'complet' => $libelleComplet,
            ];
        }

        $categorise = array_any($entrees, fn (array $entree): bool => $entree['categorie'] !== null);

        if (! $categorise) {
            return ['categorise' => false, 'categories' => [], 'entrees' => $entrees];
        }

        foreach ($entrees as $index => $entree) {
            $entrees[$index]['categorie'] ??= self::CATEGORIE_SANS_SEPARATEUR;
        }

        $categories = array_values(array_unique(array_column($entrees, 'categorie')));

        // Tri naturel insensible à la casse, « Autres » toujours en dernier.
        usort($categories, function (string $a, string $b): int {
            if ($a === self::CATEGORIE_SANS_SEPARATEUR || $b === self::CATEGORIE_SANS_SEPARATEUR) {
                return ($a === self::CATEGORIE_SANS_SEPARATEUR) <=> ($b === self::CATEGORIE_SANS_SEPARATEUR);
            }

            return strnatcasecmp($a, $b);
        });

        return ['categorise' => true, 'categories' => $categories, 'entrees' => $entrees];
    }
}
