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
 * Import des données legacy du domaine « Contrats de maintenance »
 * (gestion-de-parc) vers les tables contrats_maintenance /
 * contrat_maintenance_site / historiques_solde_contrat_maintenance (Phase 8,
 * doc/migration-laravel/00-plan-migration.md du dépôt gestion-de-parc).
 *
 * Dépend des Phases 1 (référentiel), 2 (clients, sites) et 7 (interventions) déjà
 * importées : les id legacy y ayant été préservés à l'identique, les FK de
 * `t90_contrat_maintenance` et `t90_17_site_cm` sont reprises sans mapping.
 *
 * **100 % SQL natif**, comme la Phase 7 : aucune colonne de ce domaine n'est
 * chiffrée côté legacy, rien ne doit donc transiter par les casts Eloquent. Tout
 * passe par des INSERT ... SELECT — ni `forceCreate`, ni boucle PHP.
 *
 * Encodage (section « Encodage » du plan de migration) : lecture via la
 * connexion `legacy`, déclarée explicitement en latin1, et chaque colonne texte
 * passe par CONVERT(... USING utf8mb4), effectué nativement par MySQL. Vérifié
 * avant écriture : aucun octet dans la plage 0x80-0x9F sur les colonnes texte
 * des trois tables, le contenu est de l'ISO-8859-1 propre.
 *
 * Durées : toutes les colonnes TIME deviennent des entiers minutes
 * (`ROUND(TIME_TO_SEC(...) / 60)`), y compris `t90_17_site_cm.frais` qui est
 * bien une durée malgré son nom. Les valeurs négatives sont nombreuses et
 * légitimes sur les colonnes de solde (dette d'heures) : TIME_TO_SEC les rend
 * correctement, et les colonnes cibles sont des entiers signés.
 *
 * Anomalies de données legacy constatées AVANT écriture de cette commande, et
 * traitées explicitement ci-dessous (cf. méthodes concernées) :
 *  - `mode_envoi` vaut 0 sur les 903 lignes, valeur absente de l'enum cible ;
 *  - `plafonner` (25 lignes) et `plafonnement` (3922 lignes) portent la chaîne
 *    vide, valeur pourtant absente de leur ENUM('0','1') ;
 *  - une ligne de `t90_17_site_cm` référence un site inexistant.
 */
#[Signature('contrats-maintenance:import {--fresh : Vide les tables de destination avant import}')]
#[Description('Importe les données legacy des contrats de maintenance, de leurs sites couverts et de leur historique de solde')]
class ImportContratsMaintenance extends Command
{
    use RattacheParametresSimples;

    /**
     * Tables de destination, dans l'ordre de dépendance (FK).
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

    /**
     * Contrôle préalable : `interventions.contrat_maintenance_id` porte une
     * contrainte de clé étrangère vers `contrats_maintenance`, posée dès la
     * création de la table (migration `create_interventions_tables`) ; une
     * valeur sans contrat correspondant la ferait échouer.
     *
     * Simple avertissement, jamais un blocage : c'est la contrainte elle-même,
     * au moment de la migration, qui fait autorité. Vérifié sur les données
     * réelles avant écriture de cette commande : 0 valeur orpheline.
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
     * Contrats de maintenance (legacy `t90_contrat_maintenance`, 903 lignes).
     *
     * Le contrat `id_cm = 1` (« hors CM », convention réservée) est importé
     * normalement : son exclusion côté legacy ne concernait qu'un export précis
     * (`suivi_cm_a_la_date_du_jour.php`), ce n'est pas une règle d'intégrité.
     *
     * Transformations notables, toutes vérifiées sur les données réelles :
     *
     * 1. `prix`, `prix_hors_forfait` et `unite` sont repris directement. Le
     *    plan de migration prévoyait un REPLACE(',', '.') avant conversion :
     *    inutile ici, ces colonnes sont typées `float`/`int` côté legacy (et non
     *    varchar), 0 valeur contient une virgule. La conversion virgule/point
     *    documentée est celle que le PHP legacy appliquait à la SAISIE, avant
     *    écriture — elle n'a laissé aucune trace en base.
     * 2. `mode_envoi` vaut 0 sur la totalité des 903 lignes, valeur qui n'existe
     *    pas dans l'enum cible ModeEnvoiCompteRendu (1 = lien mail,
     *    2 = pièce jointe). Elle est donc ramenée à NULL (« non renseigné »),
     *    seule lecture honnête : le `<select>` correspondant est désactivé côté
     *    legacy, la fonctionnalité n'a jamais été utilisée. Toute valeur hors
     *    1/2 est traitée de la même façon, pour ne pas dépendre de ce constat.
     * 3. `plafonner` est déclaré ENUM('0','1') NOT NULL mais porte la chaîne vide
     *    sur 25 lignes (valeur hors énumération, tolérée par un sql_mode non
     *    strict). Seul `'1'` est lu comme vrai : la chaîne vide devient `false`,
     *    comme `'0'`.
     * 4. `telemaintenance` (int 0/1) et `excedent_facturable` (tinyint 0/1) sont
     *    des booléens propres, sans valeur inattendue.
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
     * Sites couverts par un contrat et leur durée de déplacement forfaitaire
     * (legacy `t90_17_site_cm`, 1732 lignes).
     *
     * `frais` (TIME) est bien une DURÉE malgré son nom : le formulaire legacy la
     * compose à partir de deux champs heures/minutes. Elle est convertie en
     * minutes comme les autres durées.
     *
     * La jointure sur `sites` n'est pas décorative : une ligne legacy
     * (`id_site_fk = 297`, `id_cm_fk = 535`) référence un site qui n'existe pas,
     * pas même dans `t17_site` — la contrainte de clé étrangère legacy n'a donc
     * jamais été vérifiée sur cette ligne. Elle est écartée, avec avertissement,
     * plutôt que de faire échouer tout l'import sur une incohérence antérieure.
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
     * Historique mensuel du solde (legacy `t91_historique_solde_cm`, 32278
     * lignes).
     *
     * La table source n'a pas de clé primaire : la colonne `id` de destination
     * est auto-incrémentée, aucun id legacy n'est à préserver (rien ne référence
     * ces lignes).
     *
     * `annee_mois` (varchar(6), « 202609 ») devient une vraie date positionnée au
     * premier jour du mois. Vérifié avant import : les 32278 valeurs respectent
     * le format `AAAAMM`, et aucun couple (contrat, mois) n'est en double — la
     * contrainte d'unicité de destination passe sans nettoyage préalable.
     *
     * `plafonnement` est déclaré ENUM('0','1') NOT NULL mais porte la chaîne vide
     * sur 3922 lignes (12 % du volume) : même traitement que `plafonner` sur le
     * contrat, seul `'1'` est lu comme vrai.
     *
     * Les soldes sont massivement négatifs (14169 lignes sur `solde_debut`,
     * 15905 sur `a_reporter`) : c'est une donnée métier légitime (heures
     * consommées au-delà du forfait), conservée telle quelle par TIME_TO_SEC.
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
     * Contrôle visuel obligatoire (section « Encodage » du plan de migration) :
     * échantillonne des lignes réellement accentuées côté legacy et affiche leur
     * valeur en face de celle importée, pour vérification humaine — un comptage
     * de lignes ne suffit pas à détecter une corruption de charset.
     *
     * La valeur source est récupérée en hexadécimal (HEX()) puis décodée en PHP
     * depuis ses octets latin1 bruts : cela évite toute dépendance au charset de
     * la session utilisée pour l'affichage, qui fausserait le contrôle lui-même.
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
