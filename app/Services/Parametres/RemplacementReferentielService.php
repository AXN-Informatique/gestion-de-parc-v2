<?php

declare(strict_types=1);

namespace App\Services\Parametres;

use App\Models\Carte;
use App\Models\Ecran;
use App\Models\Logiciel;
use App\Models\ModeleImprimante;
use App\Models\ModelePoste;
use App\Models\ParametreSimple;
use App\Models\Peripherique;
use App\Models\Processeur;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Workflow « Remplacer » du référentiel : désactiver, réaffecter, supprimer.
 *
 * Transposition de RT-5, implémenté à l'identique dans six popups du legacy
 * (modif_processeur_pop.php, modif_imprimante_pop.php, modif_poste_pop.php,
 * modif_ecran_pop.php, modif_carte_pop.php, modif_logiciel_pop.php), la septième
 * (modif_peripherique_pop.php) étant non fonctionnelle.
 *
 * Règles reproduites :
 *  - garde 1 : un item encore actif ne peut pas être supprimé
 *    (« Impossible de supprimer si encore actif », modif_processeur_pop.php:14-17) ;
 *    décision D33 : cette garde est rétablie pour les périphériques, où le legacy
 *    l'avait laissée commentée (R13-A) ;
 *  - garde 2 : un item encore référencé par l'inventaire ne peut pas être supprimé
 *    (`GetRecordCount`, modif_processeur_pop.php:44) ; le formulaire de
 *    réaffectation en masse est le moyen d'atteindre cette condition ;
 *  - cibles de remplacement : items actifs uniquement (modif_processeur_pop.php:54-58).
 *
 * Écarts assumés (voir ANALYSE-PARAMETRES.md § 6) :
 *  - D41 : la réaffectation et la suppression forment une opération atomique, là où
 *    le legacy imposait deux soumissions successives (artefact de re-rendu de page) ;
 *  - D34 : pour les périphériques, la table et la colonne cibles sont corrigées
 *    (le legacy visait `t03_poste.id_peripherique_fk`, colonne inexistante, et
 *    supprimait dans `t04_processeur`) ;
 *  - garde 3 (nouvelle) : tant qu'une table référençante n'est pas migrée, l'absence
 *    de référence n'est pas démontrable et la suppression est refusée. Sans cette
 *    garde, supprimer un item en phase 1 casserait silencieusement l'inventaire
 *    lors de sa migration.
 */
class RemplacementReferentielService
{
    /**
     * Colonnes qui référencent chaque table du référentiel.
     *
     * Les tables sont nommées selon les conventions cibles 2.0 ; celles du domaine
     * inventaire ne sont pas encore migrées (phase ultérieure).
     *
     * @var array<class-string, array<int, array{table: string, colonne: string, legacy: string}>>
     */
    private const array REFERENCES = [
        Processeur::class => [
            ['table' => 'postes', 'colonne' => 'processeur_id', 'legacy' => 't03_poste.id_processeur_fk'],
        ],
        ModelePoste::class => [
            ['table' => 'postes', 'colonne' => 'modele_poste_id', 'legacy' => 't03_poste.id_poste_modele_fk'],
        ],
        ModeleImprimante::class => [
            ['table' => 'imprimantes', 'colonne' => 'modele_imprimante_id', 'legacy' => 't10_imprimante.id_imprimante_modele_fk'],
        ],
        Ecran::class => [
            ['table' => 'postes_ecrans', 'colonne' => 'ecran_id', 'legacy' => 't03_09_poste_ecran.id_ecran_fk'],
        ],
        Carte::class => [
            ['table' => 'postes_cartes', 'colonne' => 'carte_id', 'legacy' => 't03_05_poste_carte.id_carte_fk'],
        ],
        Logiciel::class => [
            ['table' => 'clients_logiciels', 'colonne' => 'logiciel_id', 'legacy' => 't01_08_client_logiciel.id_logiciel_fk'],
        ],
        Peripherique::class => [
            ['table' => 'postes_peripheriques', 'colonne' => 'peripherique_id', 'legacy' => 't03_13_poste_peripherique.id_peripherique_fk'],
        ],
    ];

    /**
     * Désignation des tables référençantes, pour le détail affiché avant une
     * réaffectation.
     *
     * @var array<string, string>
     */
    private const array LIBELLES_TABLES = [
        'postes' => 'postes',
        'imprimantes' => 'imprimantes',
        'postes_ecrans' => 'écrans de postes',
        'postes_cartes' => 'cartes de postes',
        'postes_peripheriques' => 'périphériques de postes',
        'postes_protocoles' => 'protocoles de postes',
        'clients_logiciels' => 'licences clients',
        'ecrans' => 'écrans',
        'modeles_imprimantes' => 'modèles d’imprimantes',
        'peripheriques' => 'périphériques',
        'modeles_postes' => 'modèles de postes',
        'types_postes_avec_ecran' => 'inscription « écran obligatoire »',
        'logiciels' => 'logiciels',
        'contrats_maintenance' => 'contrats de maintenance',
        'demandes_interventions' => 'demandes d’intervention',
    ];

    /**
     * Colonnes déclarées comme référençant l'item.
     *
     * @return array<int, array{table: string, colonne: string, legacy: string}>
     */
    public function references(Model $item): array
    {
        if ($item instanceof ParametreSimple) {
            return $item::type()->references();
        }

        return self::REFERENCES[$item::class] ?? [];
    }

    /**
     * Tables référençantes déclarées mais absentes du schéma : l'absence de
     * référence n'y est pas vérifiable.
     *
     * @return array<int, string>
     */
    public function tablesNonMigrees(Model $item): array
    {
        $manquantes = [];

        foreach ($this->references($item) as $reference) {
            if (! Schema::hasTable($reference['table'])) {
                $manquantes[] = $reference['table'];
            }
        }

        return array_values(array_unique($manquantes));
    }

    /**
     * Nombre d'enregistrements qui référencent l'item, dans les tables migrées.
     */
    public function nombreDeReferences(Model $item): int
    {
        $total = 0;

        foreach ($this->references($item) as $reference) {
            if (! Schema::hasTable($reference['table'])) {
                continue;
            }

            $total += DB::table($reference['table'])
                ->where($reference['colonne'], $item->getKey())
                ->count();
        }

        return $total;
    }

    /**
     * Enregistrements qui référencent l'item, détaillés par table référençante
     * (tables migrées seulement, tables sans référence omises).
     *
     * @return array<int, array{table: string, libelle: string, nombre: int}>
     */
    public function referencesParTable(Model $item): array
    {
        $detail = [];

        foreach ($this->references($item) as $reference) {
            if (! Schema::hasTable($reference['table'])) {
                continue;
            }

            $nombre = DB::table($reference['table'])->where($reference['colonne'], $item->getKey())->count();

            if ($nombre === 0) {
                continue;
            }

            $table = $reference['table'];
            $detail[$table] ??= ['table' => $table, 'libelle' => self::LIBELLES_TABLES[$table] ?? $table, 'nombre' => 0];
            $detail[$table]['nombre'] += $nombre;
        }

        return array_values($detail);
    }

    /**
     * Motif qui empêche la suppression de l'item, ou null si elle est possible.
     */
    public function motifDeBlocage(Model $item): ?string
    {
        if ($item->actif ?? false) {
            return 'Impossible de supprimer cet élément tant qu’il est actif.';
        }

        $nonMigrees = $this->tablesNonMigrees($item);

        if ($nonMigrees !== []) {
            return \sprintf(
                'Impossible de vérifier que cet élément n’est plus utilisé : %s pas encore migrée(s) (%s).',
                \count($nonMigrees) > 1 ? 'tables' : 'table',
                implode(', ', $nonMigrees),
            );
        }

        $references = $this->nombreDeReferences($item);

        if ($references > 0) {
            return \sprintf(
                'Impossible de supprimer cet élément : il est encore utilisé par %d enregistrement(s). Réaffectez-les d’abord.',
                $references,
            );
        }

        return null;
    }

    /**
     * Les deux gardes du legacy (inactif ET plus aucune référence), plus la garde
     * de démontrabilité.
     */
    public function peutEtreSupprime(Model $item): bool
    {
        return $this->motifDeBlocage($item) === null;
    }

    /**
     * Cibles possibles d'une réaffectation : items actifs de la même table,
     * l'item courant exclu.
     *
     * Le scope `actifs()` est celui de ModeleReferentiel : toutes les tables du
     * référentiel étant passées à l'archivage, il exclut les items dont
     * `deleted_at` est renseigné.
     *
     * @return Collection<int, Model>
     */
    public function ciblesDeRemplacement(Model $item): Collection
    {
        $query = $item->newQuery()
            ->whereKeyNot($item->getKey())
            ->actifs();

        // `ModelePoste::libelleComplet()` accède aux relations `marque` et
        // `typePoste` : sans eager loading, le tri ci-dessous déclenche deux
        // requêtes par candidat (N+1), soit plusieurs milliers de requêtes sur
        // la table complète (~1149 lignes actives constatées).
        if ($item instanceof ModelePoste) {
            $query->with(['marque', 'typePoste']);
        }

        return $query->get()->sortBy(fn (Model $cible): string => $cible->libelleComplet())->values();
    }

    /**
     * Réaffecte les enregistrements qui référencent l'item vers la cible fournie,
     * puis supprime l'item — en une seule transaction (D41).
     *
     * @throws RuntimeException si une garde n'est pas satisfaite
     */
    public function remplacerEtSupprimer(Model $item, ?int $cibleId = null): void
    {
        if ($item->actif ?? false) {
            throw new RuntimeException('Impossible de supprimer cet élément tant qu’il est actif.');
        }

        $nonMigrees = $this->tablesNonMigrees($item);

        if ($nonMigrees !== []) {
            throw new RuntimeException(\sprintf(
                'Impossible de vérifier que cet élément n’est plus utilisé : table(s) %s pas encore migrée(s).',
                implode(', ', $nonMigrees),
            ));
        }

        DB::transaction(function () use ($item, $cibleId): void {
            if ($cibleId !== null) {
                $this->reaffecter($item, $cibleId);
            }

            $references = $this->nombreDeReferences($item);

            if ($references > 0) {
                throw new RuntimeException(\sprintf(
                    'Impossible de supprimer cet élément : il est encore utilisé par %d enregistrement(s).',
                    $references,
                ));
            }

            // L'item est déjà archivé (garde ci-dessus) : ce `delete()` doit être
            // définitif. `delete()` seul ne fait ici qu'un second soft delete
            // (deleted_at déjà renseigné, simplement republié), ce qui laisse la
            // ligne en base indéfiniment malgré l'écran « Supprimer ».
            $item->forceDelete();
        });
    }

    /**
     * Réaffecte en masse les enregistrements référençant l'item vers la cible.
     *
     * @return int nombre d'enregistrements réaffectés
     *
     * @throws RuntimeException si la cible n'est pas un item valide
     */
    public function reaffecter(Model $item, int $cibleId): int
    {
        $cible = $this->ciblesDeRemplacement($item)->firstWhere($item->getKeyName(), $cibleId);

        if ($cible === null) {
            throw new RuntimeException('L’élément de remplacement choisi n’est pas valide.');
        }

        $reaffectes = 0;

        foreach ($this->references($item) as $reference) {
            if (! Schema::hasTable($reference['table'])) {
                continue;
            }

            $reaffectes += DB::table($reference['table'])
                ->where($reference['colonne'], $item->getKey())
                ->update([$reference['colonne'] => $cibleId]);
        }

        return $reaffectes;
    }
}
