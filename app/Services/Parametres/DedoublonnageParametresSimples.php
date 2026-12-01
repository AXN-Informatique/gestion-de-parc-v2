<?php

declare(strict_types=1);

namespace App\Services\Parametres;

use App\Enums\TypeParametreSimple;
use App\Models\ParametreSimple;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Fusion des doublons des paramètres simples hérités du legacy.
 *
 * Le legacy n'avait aucun contrôle serveur sur `t00_liste` (RT-3) : 57 libellés y
 * sont saisis plusieurs fois (`MGE` ×9, `ASUS`/`Asus`, `slimline `/`Slimline`…),
 * et les fiches sont réparties entre les copies. Deux éléments sont des doublons
 * lorsque leurs libellés sont identiques aux majuscules, aux accents et aux
 * espaces près, ou lorsque l'un est une faute de frappe de l'autre, recensée
 * dans CORRECTIONS (validées avec Sylvain le 2026-12-01).
 *
 * Dans chaque groupe, l'élément conservé est celui qui porte le libellé correct
 * (pas une faute recensée), puis l'élément actif, puis le plus utilisé, puis le
 * plus ancien. Toutes les fiches des autres copies lui sont
 * rattachées, puis les copies sont supprimées définitivement. Les contraintes
 * d'unicité des tables référençantes sont respectées :
 *  - `types_postes_avec_ecran.type_poste_id` et `postes_protocoles (poste_id,
 *    protocole_id)` : la ligne de la copie est supprimée si l'élément conservé
 *    est déjà présent ;
 *  - `modeles_postes (marque_id, type_poste_id, modele)` : un modèle qui
 *    entrerait en collision est fusionné dans le modèle existant (ses postes y
 *    sont rattachés, puis il est supprimé).
 */
class DedoublonnageParametresSimples
{
    /**
     * Fautes de frappe du legacy, par paramètre : clé de comparaison de la faute
     * => clé de comparaison du libellé correct.
     *
     * @var array<string, array<string, string>>
     */
    public const array CORRECTIONS = [
        'marques' => [
            'lexmarrk' => 'lexmark',
            'kiocera' => 'kyocera',
            'oliveti' => 'olivetti',
            'zeabra' => 'zebra',
            'toshi ba' => 'toshiba',
            'noname' => 'no name',
            'wise' => 'wyse',
            'tekna' => 'teckna',
        ],
        'systemes-exploitation' => [
            'vmaware esxi 6.5' => 'vmware esxi 6.5',
            'windows server 2019 standard' => 'windows serveur 2019 standard',
        ],
        'types-peripheriques' => [
            'etiquetteuse' => 'etiqueteuse',
        ],
        'editeurs-logiciels' => [
            'kasperskty' => 'kaspersky',
            'teklinx' => 'teklynx',
            'prouethean' => 'promethean',
            'segilog' => 'cegilog',
        ],
    ];

    /**
     * Fusionne les doublons de tous les paramètres simples.
     *
     * @return array<int, array{parametre: TypeParametreSimple, conserve: ParametreSimple, supprimes: Collection<int, ParametreSimple>, references: int}>
     */
    public function dedoublonner(bool $simulation = false): array
    {
        DB::beginTransaction();

        try {
            $fusions = [];

            foreach (TypeParametreSimple::cases() as $type) {
                foreach ($this->groupes($type) as $groupe) {
                    $fusions[] = $this->fusionner($type, $groupe);
                }

                $this->renumeroterOrdre($type);
            }
        } catch (\Throwable $throwable) {
            DB::rollBack();

            throw $throwable;
        }

        $simulation ? DB::rollBack() : DB::commit();

        return $fusions;
    }

    /**
     * Groupes de doublons d'un paramètre, élément à conserver en tête.
     *
     * @return Collection<int, Collection<int, ParametreSimple>>
     */
    public function groupes(TypeParametreSimple $type): Collection
    {
        return $type->modele()::withTrashed()
            ->orderBy('id')
            ->get()
            ->groupBy(fn (ParametreSimple $element): string => self::cleDeGroupe($type, $element->libelle))
            ->filter(fn (Collection $groupe): bool => $groupe->count() > 1)
            ->map(fn (Collection $groupe): Collection => $groupe
                ->sortBy([
                    fn (ParametreSimple $a, ParametreSimple $b): int => (int) self::estUneFaute($type, $a->libelle) <=> (int) self::estUneFaute($type, $b->libelle),
                    fn (ParametreSimple $a, ParametreSimple $b): int => (int) $b->actif <=> (int) $a->actif,
                    fn (ParametreSimple $a, ParametreSimple $b): int => $this->nombreDeReferences($type, $b) <=> $this->nombreDeReferences($type, $a),
                    fn (ParametreSimple $a, ParametreSimple $b): int => $a->id <=> $b->id,
                ])
                ->values())
            ->values();
    }

    /**
     * Libellé ramené à sa forme comparable : minuscules, sans accents, espaces
     * normalisés.
     */
    public static function cleDeComparaison(string $libelle): string
    {
        return Str::squish(mb_strtolower(Str::ascii($libelle)));
    }

    /**
     * Clé de regroupement : celle du libellé correct pour une faute recensée.
     */
    public static function cleDeGroupe(TypeParametreSimple $type, string $libelle): string
    {
        $cle = self::cleDeComparaison($libelle);

        return self::CORRECTIONS[$type->value][$cle] ?? $cle;
    }

    public static function estUneFaute(TypeParametreSimple $type, string $libelle): bool
    {
        return isset(self::CORRECTIONS[$type->value][self::cleDeComparaison($libelle)]);
    }

    public function nombreDeReferences(TypeParametreSimple $type, ParametreSimple $element): int
    {
        $total = 0;

        foreach ($type->references() as $reference) {
            $total += DB::table($reference['table'])->where($reference['colonne'], $element->id)->count();
        }

        return $total;
    }

    /**
     * @param  Collection<int, ParametreSimple>  $groupe
     * @return array{parametre: TypeParametreSimple, conserve: ParametreSimple, supprimes: Collection<int, ParametreSimple>, references: int}
     */
    private function fusionner(TypeParametreSimple $type, Collection $groupe): array
    {
        $conserve = $groupe->first();
        $supprimes = $groupe->slice(1)->values();
        $references = 0;

        foreach ($supprimes as $doublon) {
            $references += $this->nombreDeReferences($type, $doublon);

            foreach ($type->references() as $reference) {
                $this->reaffecter($reference['table'], $reference['colonne'], $doublon->id, $conserve->id);
            }

            $doublon->forceDelete();
        }

        // Libellé débarrassé des espaces parasites (`slimline `, `Windows  Serveur`).
        $conserve->forceFill(['libelle' => Str::squish($conserve->libelle)])->saveQuietly();

        return [
            'parametre' => $type,
            'conserve' => $conserve,
            'supprimes' => $supprimes,
            'references' => $references,
        ];
    }

    private function reaffecter(string $table, string $colonne, int $doublonId, int $conserveId): void
    {
        match ($table) {
            'types_postes_avec_ecran' => $this->reaffecterUnique($table, $colonne, $doublonId, $conserveId, []),
            'postes_protocoles' => $this->reaffecterUnique($table, $colonne, $doublonId, $conserveId, ['poste_id']),
            'modeles_postes' => $this->reaffecterModelesPostes($colonne, $doublonId, $conserveId),
            default => DB::table($table)->where($colonne, $doublonId)->update([$colonne => $conserveId]),
        };
    }

    /**
     * Réaffectation sur une table où la colonne fait partie d'une clé unique : la
     * ligne de la copie est supprimée lorsque l'élément conservé y figure déjà
     * pour les mêmes valeurs des autres colonnes de la clé.
     *
     * @param  array<int, string>  $autresColonnesDeLaCle
     */
    private function reaffecterUnique(string $table, string $colonne, int $doublonId, int $conserveId, array $autresColonnesDeLaCle): void
    {
        foreach (DB::table($table)->where($colonne, $doublonId)->get() as $ligne) {
            $memeCle = function (int $id) use ($table, $colonne, $ligne, $autresColonnesDeLaCle): Builder {
                $requete = DB::table($table)->where($colonne, $id);

                foreach ($autresColonnesDeLaCle as $autre) {
                    $requete->where($autre, $ligne->{$autre});
                }

                return $requete;
            };

            $memeCle($conserveId)->exists()
                ? $memeCle($doublonId)->delete()
                : $memeCle($doublonId)->update([$colonne => $conserveId]);
        }
    }

    /**
     * Réaffectation des modèles de postes, uniques sur (marque, type, modèle) : un
     * modèle qui entrerait en collision est fusionné dans le modèle existant.
     */
    private function reaffecterModelesPostes(string $colonne, int $doublonId, int $conserveId): void
    {
        foreach (DB::table('modeles_postes')->where($colonne, $doublonId)->get() as $modele) {
            $existant = DB::table('modeles_postes')
                ->where('marque_id', $colonne === 'marque_id' ? $conserveId : $modele->marque_id)
                ->where('type_poste_id', $colonne === 'type_poste_id' ? $conserveId : $modele->type_poste_id)
                ->where('modele', $modele->modele)
                ->first();

            if ($existant === null) {
                DB::table('modeles_postes')->where('id', $modele->id)->update([$colonne => $conserveId]);

                continue;
            }

            DB::table('postes')->where('modele_poste_id', $modele->id)->update(['modele_poste_id' => $existant->id]);

            // Le modèle conservé reste proposé à la saisie si la copie l'était.
            if ($modele->deleted_at === null && $existant->deleted_at !== null) {
                DB::table('modeles_postes')->where('id', $existant->id)->update(['deleted_at' => null]);
            }

            DB::table('modeles_postes')->where('id', $modele->id)->delete();
        }
    }

    /**
     * Ordre ramené à 1..N après suppression des copies, sans changer le classement.
     */
    private function renumeroterOrdre(TypeParametreSimple $type): void
    {
        $ids = $type->modele()::withTrashed()->ordonnes()->pluck('id');

        foreach ($ids as $position => $id) {
            DB::table($type->table())->where('id', $id)->update(['ordre' => $position + 1]);
        }
    }
}
