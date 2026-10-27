<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Import des données legacy du domaine « Référentiel » (gestion-de-parc) vers
 * les tables listes/processeurs/cartes/ecrans/peripheriques/modeles_imprimantes/
 * modeles_postes/types_postes_avec_ecran (Phase 1, doc/migration-laravel/
 * 00-plan-migration.md du dépôt gestion-de-parc).
 *
 * Encodage : toute la lecture se fait via la connexion `legacy` (config/database.php),
 * déclarée explicitement en latin1 — jamais laissée à deviner par le driver — et
 * chaque colonne texte transite par CONVERT(... USING utf8mb4), effectué nativement
 * par MySQL (les deux bases vivant sur le même serveur, l'INSERT ... SELECT peut
 * qualifier directement la base de destination).
 *
 * Identifiants : les id sources sont préservés à l'identique (décision D13 du
 * domaine : ils sont référencés par des FK dans des tables pas encore migrées).
 *
 * `listes.code` : laissé à NULL, absent du legacy `t00_liste` (choix déjà validé
 * par ListeRequest — voir la Phase 1 du plan de migration).
 *
 * `listes.famille` : normalisée en minuscules (décision D4 — le legacy mélangeait
 * `Marque`/`marque`, `Etat_tache`/`etat_tache`, `Protocole`/`protocole`, rendus
 * fonctionnellement identiques par la collation `latin1_swedish_ci`). Les familles
 * mortes `type_immobilisation`/`immo_absence` ne sont pas reprises (décision D5).
 */
#[Signature('referentiel:import {--fresh : Vide les tables de destination avant import}')]
#[Description('Importe les données legacy du référentiel (listes, processeurs, cartes, écrans, périphériques, modèles imprimantes/postes, types de postes avec écran)')]
class ImportReferentiel extends Command
{
    /**
     * Tables de destination, dans l'ordre de dépendance (FK vers `listes`).
     *
     * @var array<int, string>
     */
    private const array TABLES = [
        'listes',
        'processeurs',
        'cartes',
        'ecrans',
        'peripheriques',
        'modeles_imprimantes',
        'modeles_postes',
        'types_postes_avec_ecran',
    ];

    public function handle(): int
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                $this->components->error("Table absente : {$table}. Lancez d'abord php artisan migrate.");

                return Command::FAILURE;
            }
        }

        $tablesNonVides = array_values(array_filter(
            self::TABLES,
            fn (string $table): bool => DB::table($table)->exists(),
        ));

        if ($tablesNonVides !== [] && ! $this->option('fresh')) {
            $this->components->error(\sprintf(
                'Table(s) déjà peuplée(s) : %s. Relancez avec --fresh pour les vider avant réimport (jamais de réimport sans vider, sous peine de double conversion).',
                implode(', ', $tablesNonVides),
            ));

            return Command::FAILURE;
        }

        if ($this->option('fresh')) {
            $this->viderTables();
        }

        DB::connection('legacy')->transaction(function (): void {
            $this->importerListes();
            $this->importerProcesseurs();
            $this->importerCartes();
            $this->importerEcrans();
            $this->importerPeripheriques();
            $this->importerModelesImprimantes();
            $this->importerModelesPostes();
            $this->importerTypesPostesAvecEcran();
        });

        $this->afficherComptages();
        $this->controleVisuel();

        $this->components->info('Import du référentiel terminé.');

        return Command::SUCCESS;
    }

    private function viderTables(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach (array_reverse(self::TABLES) as $table) {
            DB::table($table)->truncate();
        }

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Base de destination, pour qualifier les tables cibles dans les requêtes
     * exécutées sur la connexion `legacy` (dont la base par défaut est le legacy).
     */
    private function destination(): string
    {
        return (string) config('database.connections.mysql.database');
    }

    private function importerListes(): void
    {
        $destination = $this->destination();

        DB::connection('legacy')->statement(<<<SQL
            INSERT INTO `{$destination}`.`listes`
                (id, famille, code, libelle, ordre, deleted_at, created_at, updated_at)
            SELECT
                id_liste,
                LOWER(CONVERT(famille USING utf8mb4)),
                NULL,
                CONVERT(libelle USING utf8mb4),
                COALESCE(ordre, 0),
                IF(t00_actif, NULL, NOW()),
                NOW(),
                NOW()
            FROM t00_liste
            WHERE famille IS NOT NULL
              AND LOWER(famille) NOT IN ('type_immobilisation', 'immo_absence')
            SQL);
    }

    private function importerProcesseurs(): void
    {
        $destination = $this->destination();

        DB::connection('legacy')->statement(<<<SQL
            INSERT INTO `{$destination}`.`processeurs`
                (id, nom, compatible_windows_11, deleted_at, created_at, updated_at)
            SELECT
                id_processeur,
                CONVERT(nom_processeur USING utf8mb4),
                COALESCE(compatible_windows_11, 0),
                IF(t04_actif, NULL, NOW()),
                NOW(),
                NOW()
            FROM t04_processeur
            SQL);
    }

    private function importerCartes(): void
    {
        $destination = $this->destination();

        DB::connection('legacy')->statement(<<<SQL
            INSERT INTO `{$destination}`.`cartes`
                (id, nom, debit, deleted_at, created_at, updated_at)
            SELECT
                id_carte,
                CONVERT(nom_carte USING utf8mb4),
                CONVERT(debit_carte USING utf8mb4),
                IF(t05_actif, NULL, NOW()),
                NOW(),
                NOW()
            FROM t05_carte
            SQL);
    }

    private function importerEcrans(): void
    {
        $destination = $this->destination();

        DB::connection('legacy')->statement(<<<SQL
            INSERT INTO `{$destination}`.`ecrans`
                (id, marque_id, modele, taille, deleted_at, created_at, updated_at)
            SELECT
                id_ecran,
                id_marque_ecran_fk,
                CONVERT(modele_ecran USING utf8mb4),
                CONVERT(taille_ecran USING utf8mb4),
                IF(t09_actif, NULL, NOW()),
                NOW(),
                NOW()
            FROM t09_ecran
            SQL);
    }

    private function importerPeripheriques(): void
    {
        $destination = $this->destination();

        DB::connection('legacy')->statement(<<<SQL
            INSERT INTO `{$destination}`.`peripheriques`
                (id, type_id, marque_id, caracteristiques, deleted_at, created_at, updated_at)
            SELECT
                id_peripherique,
                id_type_peripherique_fk,
                id_marque_peripherique_fk,
                CONVERT(caracteristiques_peripherique USING utf8mb4),
                IF(t13_actif, NULL, NOW()),
                NOW(),
                NOW()
            FROM t13_peripherique
            SQL);
    }

    private function importerModelesImprimantes(): void
    {
        $destination = $this->destination();

        DB::connection('legacy')->statement(<<<SQL
            INSERT INTO `{$destination}`.`modeles_imprimantes`
                (id, marque_id, modele, technologie_id, couleur, deleted_at, created_at, updated_at)
            SELECT
                id_imprimante_modele,
                id_marque_imprimante_fk,
                CONVERT(modele_imprimante USING utf8mb4),
                id_technologie_imprimante_fk,
                COALESCE(couleur, 0),
                IF(t11_actif, NULL, NOW()),
                NOW(),
                NOW()
            FROM t11_imprimante_modele
            SQL);
    }

    private function importerModelesPostes(): void
    {
        $destination = $this->destination();

        DB::connection('legacy')->statement(<<<SQL
            INSERT INTO `{$destination}`.`modeles_postes`
                (id, marque_id, type_poste_id, modele, deleted_at, created_at, updated_at)
            SELECT
                id_poste_modele,
                id_marque_fk,
                id_type_poste_fk,
                CONVERT(modele_poste USING utf8mb4),
                IF(t14_actif, NULL, NOW()),
                NOW(),
                NOW()
            FROM t14_poste_modele
            SQL);
    }

    private function importerTypesPostesAvecEcran(): void
    {
        $destination = $this->destination();

        DB::connection('legacy')->statement(<<<SQL
            INSERT INTO `{$destination}`.`types_postes_avec_ecran`
                (id, type_poste_id, created_at, updated_at)
            SELECT
                id,
                id_type_poste_fk,
                NOW(),
                NOW()
            FROM type_poste_avec_ecran
            SQL);
    }

    private function afficherComptages(): void
    {
        $this->table(
            ['Table', 'Lignes importées'],
            array_map(
                fn (string $table): array => [$table, DB::table($table)->count()],
                self::TABLES,
            ),
        );
    }

    /**
     * Contrôle visuel obligatoire (section « Encodage » du plan de migration) :
     * échantillonne des lignes réellement accentuées côté legacy et affiche leur
     * valeur en face de celle importée, pour vérification humaine — un comptage de
     * lignes ne suffit pas à détecter une corruption de charset.
     *
     * La valeur source est récupérée en hexadécimal (HEX()) puis décodée en PHP
     * depuis ses octets latin1 bruts : cela évite toute dépendance au charset de la
     * session utilisée pour l'affichage, qui pourrait fausser le contrôle lui-même.
     */
    private function controleVisuel(): void
    {
        $this->newLine();
        $this->components->info('Contrôle visuel des champs accentués (source legacy vs. destination) :');

        $this->comparerEchantillon('t00_liste', 'id_liste', 'libelle', 'listes', 'libelle');
        $this->comparerEchantillon('t04_processeur', 'id_processeur', 'nom_processeur', 'processeurs', 'nom');
        $this->comparerEchantillon('t05_carte', 'id_carte', 'nom_carte', 'cartes', 'nom');
        $this->comparerEchantillon('t13_peripherique', 'id_peripherique', 'caracteristiques_peripherique', 'peripheriques', 'caracteristiques');
        $this->comparerEchantillon('t14_poste_modele', 'id_poste_modele', 'modele_poste', 'modeles_postes', 'modele');
    }

    private function comparerEchantillon(
        string $tableSource,
        string $colonneId,
        string $colonneSource,
        string $tableDestination,
        string $colonneDestination,
    ): void {
        $lignes = DB::connection('legacy')->select(<<<SQL
            SELECT {$colonneId} AS id, HEX({$colonneSource}) AS valeur_hex
            FROM {$tableSource}
            WHERE {$colonneSource} REGEXP '[\\\\x80-\\\\xff]'
            LIMIT 3
            SQL);

        if ($lignes === []) {
            return;
        }

        $ids = array_column($lignes, 'id');

        $valeursImportees = DB::table($tableDestination)
            ->whereIn('id', $ids)
            ->pluck($colonneDestination, 'id');

        $this->table(
            ['id', "Legacy ({$tableSource}.{$colonneSource})", "Importé ({$tableDestination}.{$colonneDestination})"],
            array_map(function (object $ligne) use ($valeursImportees): array {
                $legacy = $ligne->valeur_hex === null
                    ? null
                    : mb_convert_encoding((string) hex2bin((string) $ligne->valeur_hex), 'UTF-8', 'ISO-8859-1');

                return [$ligne->id, $legacy, $valeursImportees[$ligne->id] ?? '—'];
            }, $lignes),
        );
    }
}
