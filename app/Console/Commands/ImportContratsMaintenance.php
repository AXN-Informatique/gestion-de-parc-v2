<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Concerns\RattacheParametresSimples;
use App\Enums\TypeParametreSimple;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use stdClass;

/**
 * Import legacy du domaine « Contrats de maintenance » vers contrats_maintenance,
 * contrat_maintenance_site et historiques_solde_contrat_maintenance (Phase 8).
 *
 * Dépend des Phases 1, 2 et 7 : les id legacy y sont préservés, les FK sont reprises sans mapping.
 * 100 % SQL natif (INSERT ... SELECT), aucune colonne chiffrée côté legacy ; texte converti
 * par CONVERT(... USING utf8mb4).
 *
 * Durées : les colonnes TIME deviennent des minutes (`ROUND(TIME_TO_SEC(...) / 60)`),
 * y compris `t90_17_site_cm.frais`. Les soldes négatifs (dette d'heures) sont légitimes.
 *
 * Anomalies legacy traitées : `mode_envoi` vaut 0 partout, `plafonner` et `plafonnement`
 * portent la chaîne vide, une ligne de `t90_17_site_cm` référence un site inexistant.
 */
#[Signature('contrats-maintenance:import {--fresh : Vide les tables de destination avant import}')]
#[Description('Importe les données legacy des contrats de maintenance, de leurs sites couverts et de leur historique de solde')]
class ImportContratsMaintenance extends Command
{
    use RattacheParametresSimples;

    /**
     * Tables de destination, dans l'ordre de dépendance des FK.
     *
     * @var array<int, string>
     */
    private const array TABLES = [
        'contrats_maintenance',
        'contrat_maintenance_site',
        'historiques_solde_contrat_maintenance',
    ];

    public function handle(): int
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                $this->components->error("Table absente : {$table}. Lancez d'abord php artisan migrate.");

                return self::FAILURE;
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

            return self::FAILURE;
        }

        $this->avertirInterventionsOrphelines();

        if ($this->option('fresh')) {
            $this->viderTables();
        }

        DB::connection('legacy')->transaction(function (): void {
            $this->importerContratsMaintenance();
            $this->importerSitesCouverts();
            $this->importerHistoriquesSolde();
        });

        $this->afficherComptages();
        $this->controleVisuel();

        $this->components->info('Import des contrats de maintenance terminé.');

        return self::SUCCESS;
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
     * Base de destination, pour qualifier les tables cibles sur la connexion `legacy`.
     */
    private function destination(): string
    {
        return (string) config('database.connections.mysql.database');
    }

    /**
     * Avertit (sans bloquer) si `interventions.contrat_maintenance_id` référence un contrat
     * absent : la FK posée par `create_interventions_tables` fait foi.
     */
    private function avertirInterventionsOrphelines(): void
    {
        $destination = $this->destination();

        $orphelines = (int) DB::connection('legacy')->scalar(<<<SQL
            SELECT COUNT(*)
            FROM `{$destination}`.`interventions` AS i
            LEFT JOIN t90_contrat_maintenance AS cm ON cm.id_cm = i.contrat_maintenance_id
            WHERE i.contrat_maintenance_id IS NOT NULL
              AND cm.id_cm IS NULL
            SQL);

        if ($orphelines === 0) {
            return;
        }

        $this->components->warn(\sprintf(
            '%d intervention(s) référencent un contrat de maintenance inexistant : la contrainte de clé étrangère posée par la migration les rejettera.',
            $orphelines,
        ));
    }

    /**
     * Contrats de maintenance (legacy `t90_contrat_maintenance`).
     *
     * Le contrat `id_cm = 1` (« hors CM ») est importé normalement.
     * - `prix`, `prix_hors_forfait`, `unite` : repris tels quels (déjà numériques).
     * - `mode_envoi` : 0 partout, absent de l'enum ModeEnvoiCompteRendu, donc NULL
     *   (toute valeur hors 1/2 également).
     * - `plafonner` : la chaîne vide est lue comme `false`, seul `'1'` est vrai.
     * - `telemaintenance` et `excedent_facturable` sont des booléens propres.
     */
    private function importerContratsMaintenance(): void
    {
        $destination = $this->destination();

        DB::connection('legacy')->statement(<<<SQL
            INSERT INTO `{$destination}`.`contrats_maintenance`
                (id, client_id, numero_contrat, intitule,
                 date_debut, duree_mois, date_fin,
                 type_id, etat_id,
                 commentaire_contractuel, commentaire_interne, email_envoi_compte_rendu,
                 duree_forfait_minutes, prix_unitaire_ht, prix_forfait, prix_heure_hors_forfait,
                 periodicite_id, paiement_id,
                 depassement_autorise_minutes, est_plafonne, plafond_minutes, solde_initial_minutes,
                 mode_envoi, acces_telemaintenance, depassement_facturable,
                 created_at, updated_at)
            SELECT
                id_cm,
                id_client_fk,
                CONVERT(num_cm USING utf8mb4),
                CONVERT(intitule USING utf8mb4),
                date_debut,
                duree,
                date_fin,
                {$this->sqlIdParametre(TypeParametreSimple::TypeContratMaintenance, 'id_type_fk')},
                {$this->sqlIdParametre(TypeParametreSimple::EtatContratMaintenance, 'id_etat_fk')},
                CONVERT(commentaire_contrat USING utf8mb4),
                CONVERT(commentaire_axn USING utf8mb4),
                CONVERT(mail USING utf8mb4),
                COALESCE(ROUND(TIME_TO_SEC(quantite) / 60), 0),
                CAST(unite AS DECIMAL(10, 2)),
                CAST(prix AS DECIMAL(10, 2)),
                CAST(prix_hors_forfait AS DECIMAL(10, 2)),
                {$this->sqlIdParametre(TypeParametreSimple::PeriodiciteContratMaintenance, 'NULLIF(periodicite, 0)')},
                {$this->sqlIdParametre(TypeParametreSimple::ModePaiement, 'NULLIF(paiement, 0)')},
                COALESCE(ROUND(TIME_TO_SEC(excedent_autorise) / 60), 0),
                plafonner = '1',
                COALESCE(ROUND(TIME_TO_SEC(plafond) / 60), 0),
                COALESCE(ROUND(TIME_TO_SEC(solde_initial) / 60), 0),
                CASE WHEN mode_envoi IN (1, 2) THEN mode_envoi ELSE NULL END,
                COALESCE(telemaintenance, 0) <> 0,
                excedent_facturable <> 0,
                NOW(),
                NOW()
            FROM t90_contrat_maintenance
            SQL);
    }

    /**
     * Sites couverts par un contrat et leur déplacement forfaitaire (legacy `t90_17_site_cm`).
     *
     * `frais` (TIME) est une durée, convertie en minutes. La ligne `id_site_fk = 297`,
     * `id_cm_fk = 535` référence un site inexistant : elle est écartée avec avertissement.
     */
    private function importerSitesCouverts(): void
    {
        $destination = $this->destination();

        $ignorees = (int) DB::connection('legacy')->scalar(<<<SQL
            SELECT COUNT(*)
            FROM t90_17_site_cm AS sc
            LEFT JOIN `{$destination}`.`sites` AS s ON s.id = sc.id_site_fk
            WHERE s.id IS NULL
            SQL);

        DB::connection('legacy')->statement(<<<SQL
            INSERT INTO `{$destination}`.`contrat_maintenance_site`
                (site_id, contrat_maintenance_id, duree_deplacement_minutes)
            SELECT
                sc.id_site_fk,
                sc.id_cm_fk,
                COALESCE(ROUND(TIME_TO_SEC(sc.frais) / 60), 0)
            FROM t90_17_site_cm AS sc
            INNER JOIN `{$destination}`.`sites` AS s ON s.id = sc.id_site_fk
            SQL);

        if ($ignorees > 0) {
            $this->components->warn(\sprintf(
                '%d ligne(s) de t90_17_site_cm ignorée(s) : le site référencé n’existe pas (incohérence déjà présente dans le legacy, antérieure à cet import).',
                $ignorees,
            ));
        }
    }

    /**
     * Historique mensuel du solde (legacy `t91_historique_solde_cm`).
     *
     * Sans clé primaire source : `id` est auto-incrémenté. `annee_mois` (« 202609 ») devient
     * le premier jour du mois. `plafonnement` vide est traité comme `plafonner` (seul `'1'`
     * est vrai). Les soldes négatifs sont conservés tels quels.
     */
    private function importerHistoriquesSolde(): void
    {
        $destination = $this->destination();

        DB::connection('legacy')->statement(<<<SQL
            INSERT INTO `{$destination}`.`historiques_solde_contrat_maintenance`
                (contrat_maintenance_id, solde_debut_minutes, excedent_facture_minutes,
                 depassement_valide, commentaire_depassement, est_plafonne,
                 a_reporter_minutes, mois, created_at, updated_at)
            SELECT
                id_cm_fk,
                COALESCE(ROUND(TIME_TO_SEC(solde_debut) / 60), 0),
                COALESCE(ROUND(TIME_TO_SEC(excedent_facture) / 60), 0),
                valide_excedent <> 0,
                CONVERT(commentaire_excedent USING utf8mb4),
                plafonnement = '1',
                COALESCE(ROUND(TIME_TO_SEC(a_reporter) / 60), 0),
                STR_TO_DATE(CONCAT(annee_mois, '01'), '%Y%m%d'),
                NOW(),
                NOW()
            FROM t91_historique_solde_cm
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
     * Contrôle visuel de l'encodage : affiche des lignes accentuées legacy face à leur valeur
     * importée. La source est lue en HEX() puis décodée en PHP, indépendamment du charset de session.
     */
    private function controleVisuel(): void
    {
        $this->newLine();
        $this->components->info('Contrôle visuel des champs accentués (source legacy vs. destination) :');

        $this->comparerEchantillon('t90_contrat_maintenance', 'id_cm', 'intitule', 'contrats_maintenance', 'intitule');
        $this->comparerEchantillon('t90_contrat_maintenance', 'id_cm', 'commentaire_contrat', 'contrats_maintenance', 'commentaire_contractuel');
        $this->comparerEchantillon('t90_contrat_maintenance', 'id_cm', 'commentaire_axn', 'contrats_maintenance', 'commentaire_interne');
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
            $this->line("  (aucune valeur accentuée dans {$tableSource}.{$colonneSource})");

            return;
        }

        $ids = array_column($lignes, 'id');

        $valeursImportees = DB::table($tableDestination)
            ->whereIn('id', $ids)
            ->pluck($colonneDestination, 'id');

        $this->table(
            ['id', "Legacy ({$tableSource}.{$colonneSource})", "Importé ({$tableDestination}.{$colonneDestination})"],
            array_map(function (stdClass $ligne) use ($valeursImportees): array {
                $legacy = $ligne->valeur_hex === null
                    ? null
                    : mb_convert_encoding((string) hex2bin((string) $ligne->valeur_hex), 'UTF-8', 'ISO-8859-1');

                return [
                    $ligne->id,
                    mb_substr((string) $legacy, 0, 60),
                    mb_substr((string) ($valeursImportees[$ligne->id] ?? '—'), 0, 60),
                ];
            }, $lignes),
        );
    }
}
