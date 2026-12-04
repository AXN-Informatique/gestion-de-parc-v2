<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Concerns\RattacheParametresSimples;
use App\Enums\TypeParametreSimple;
use App\Models\ElementReseau;
use App\Models\ElementTelecom;
use App\Models\Imprimante;
use App\Models\Poste;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use stdClass;

/**
 * Import legacy du domaine « Demandes d'intervention & interventions » vers objets_compte_rendu,
 * demandes_interventions, interventions et intervenants_interventions (Phase 7).
 *
 * Dépend des Phases 1 à 5 : les id legacy y sont préservés, les FK sont reprises sans mapping.
 * 100 % SQL natif (INSERT ... SELECT) : aucune colonne chiffrée côté legacy ; texte converti
 * par CONVERT(... USING utf8mb4) sur la connexion `legacy` (latin1).
 *
 * Durées : les colonnes TIME deviennent des minutes (`ROUND(TIME_TO_SEC(...) / 60)`),
 * valeurs négatives et saturée `838:59:59` comprises.
 *
 * Fichiers joints (`t95_01_fichiers_joints`, `t96_01_fichiers_joints`) : non importés,
 * cf. afficherAvertissementFichiersJoints().
 */
#[Signature('interventions:import {--fresh : Vide les tables de destination avant import}')]
#[Description('Importe les données legacy des demandes d’intervention, comptes-rendus, temps par intervenant et objets de compte-rendu')]
class ImportInterventions extends Command
{
    use RattacheParametresSimples;

    /**
     * Tables de destination, dans l'ordre de dépendance (FK).
     *
     * @var array<int, string>
     */
    private const array TABLES = [
        'objets_compte_rendu',
        'demandes_interventions',
        'interventions',
        'intervenants_interventions',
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

        if ($this->option('fresh')) {
            $this->viderTables();
        }

        DB::connection('legacy')->transaction(function (): void {
            $this->importerObjetsCompteRendu();
            $this->importerDemandesInterventions();
            $this->importerInterventions();
            $this->importerIntervenantsInterventions();
        });

        $this->afficherComptages();
        $this->controleVisuel();
        $this->afficherAvertissementFichiersJoints();

        $this->components->info('Import des demandes d’intervention et interventions terminé.');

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
     * Nom de classe échappé pour un littéral SQL : `elementable_type` stocke le nom complet
     * (pas de morphMap), antislashs doublés, dérivé de la classe pour suivre un renommage.
     */
    private function classeSql(string $classe): string
    {
        return addslashes($classe);
    }

    /**
     * Référentiel client des objets de compte-rendu (legacy `t19_objets_compte_rendu`),
     * importé en premier : `interventions` le référence.
     */
    private function importerObjetsCompteRendu(): void
    {
        $destination = $this->destination();

        DB::connection('legacy')->statement(<<<SQL
            INSERT INTO `{$destination}`.`objets_compte_rendu`
                (id, client_id, libelle, deleted_at, created_at, updated_at)
            SELECT
                id_objet_compte_rendu,
                id_client_fk,
                CONVERT(designation USING utf8mb4),
                IF(t19_actif, NULL, NOW()),
                NOW(),
                NOW()
            FROM t19_objets_compte_rendu
            SQL);
    }

    /**
     * Demandes d'intervention (legacy `t95_demande_intervention`).
     *
     * 1. Les quatre FK exclusives deviennent la relation polymorphique `elementable`
     *    (type par CASE, identifiant par COALESCE).
     * 2. `validation_adm_client` (0 non lue, 1 validée, 2 refusée) devient le booléen
     *    tri-état `validee_par_administrateur` (NULL/true/false).
     * 3. `probleme` (→ `objet`) : « Pr&eacute;ventif » est normalisé avant la conversion de
     *    charset, avec un littéral `_latin1 0xE9` (un « é » UTF-8 donnerait « Ã© »).
     *    Les textes libres (`titre`, `description_tache`, `compte_rendu`) contiennent aussi
     *    des entités HTML mais ne sont pas normalisés : nettoyage à traiter à part.
     */
    private function importerDemandesInterventions(): void
    {
        $destination = $this->destination();

        $poste = $this->classeSql(Poste::class);
        $imprimante = $this->classeSql(Imprimante::class);
        $elementReseau = $this->classeSql(ElementReseau::class);
        $elementTelecom = $this->classeSql(ElementTelecom::class);

        DB::connection('legacy')->statement(<<<SQL
            INSERT INTO `{$destination}`.`demandes_interventions`
                (id, client_id, titre, numero_ticket_client,
                 elementable_type, elementable_id,
                 date_demande, nom_demandeur, service_id, numero_affaire,
                 lieu_intervention, site_geographique, objet, description,
                 validee_par_administrateur, demandeur_axn, duree_totale_minutes,
                 etat_id, created_at, updated_at)
            SELECT
                id_demande_tache,
                id_client_fk,
                CONVERT(titre USING utf8mb4),
                num_tache_client,
                CASE
                    WHEN id_poste_fk IS NOT NULL THEN '{$poste}'
                    WHEN id_imprimante_fk IS NOT NULL THEN '{$imprimante}'
                    WHEN id_element_reseau_fk IS NOT NULL THEN '{$elementReseau}'
                    WHEN id_element_telecom_fk IS NOT NULL THEN '{$elementTelecom}'
                    ELSE NULL
                END,
                COALESCE(id_poste_fk, id_imprimante_fk, id_element_reseau_fk, id_element_telecom_fk),
                NULLIF(CAST(date_demande AS CHAR), '0000-00-00'),
                CONVERT(demandeur USING utf8mb4),
                id_service_fk,
                CONVERT(num_affaire USING utf8mb4),
                CONVERT(lieu_intervention USING utf8mb4),
                CONVERT(site_geographique USING utf8mb4),
                CONVERT(REPLACE(probleme, '&eacute;', _latin1 0xE9) USING utf8mb4),
                CONVERT(description_tache USING utf8mb4),
                CASE
                    WHEN validation_adm_client = 1 THEN 1
                    WHEN validation_adm_client = 2 THEN 0
                    ELSE NULL
                END,
                CONVERT(demandeur_axn USING utf8mb4),
                COALESCE(ROUND(TIME_TO_SEC(temps_total) / 60), 0),
                {$this->sqlIdParametre(TypeParametreSimple::EtatTache, 'id_etat_fk')},
                NOW(),
                NOW()
            FROM t95_demande_intervention
            SQL);
    }

    /**
     * Comptes-rendus d'intervention (legacy `t96_intervention`).
     *
     * `temps_intervention` n'est pas repris : accessor Intervention::dureeTotaleMinutes().
     * `date_mail`/`destinataires_mail` portent la zero-date et une chaîne vide sur la plupart
     * des lignes : ramenés à NULL (comparaison via CAST(... AS CHAR), le sql_mode strict
     * rejetant `'0000-00-00'`).
     * `id_cm_fk` est recopié brut dans `contrat_maintenance_id` (contrats importés en Phase 8).
     */
    private function importerInterventions(): void
    {
        $destination = $this->destination();

        DB::connection('legacy')->statement(<<<SQL
            INSERT INTO `{$destination}`.`interventions`
                (id, demande_intervention_id, numero_sequence, date_realisation,
                 sujet, est_installation, est_maintenance, est_formation,
                 client_logiciel_id, objet_compte_rendu_id, compte_rendu,
                 duree_trajet_minutes, pieces_vendues, commentaire_interne,
                 date_envoi_mail, destinataires_mail, site_id,
                 contrat_maintenance_id, hors_decompte_contrat_maintenance,
                 created_at, updated_at)
            SELECT
                id_intervention,
                id_demande_tache_fk,
                num_intervention_demande,
                NULLIF(CAST(date_realisation AS CHAR), '0000-00-00'),
                NULLIF(CONVERT(REPLACE(sujet, '&eacute;', _latin1 0xE9) USING utf8mb4), ''),
                sujet_install <> 0,
                sujet_maintenance <> 0,
                sujet_formation <> 0,
                id_client_logiciel_fk,
                id_objet_compte_rendu_fk,
                CONVERT(compte_rendu USING utf8mb4),
                COALESCE(ROUND(TIME_TO_SEC(temps_trajet) / 60), 0),
                CONVERT(pieces_vente USING utf8mb4),
                CONVERT(commentaire_axn USING utf8mb4),
                NULLIF(CAST(date_mail AS CHAR), '0000-00-00'),
                NULLIF(CONVERT(destinataires_mail USING utf8mb4), ''),
                id_site_fk,
                id_cm_fk,
                hors_decompte_cm = '1',
                NOW(),
                NOW()
            FROM t96_intervention
            SQL);
    }

    /**
     * Temps passé par intervenant (legacy `t97_intervenant_tache`).
     *
     * `intervenant_id` est forcé à NULL : `t98_intervenant` n'était pas importé dans `users`
     * (récupérable ensuite via `id_intervenant_fk`). Les lignes sont importées malgré tout :
     * les durées servent à Intervention::dureeTotaleMinutes().
     */
    private function importerIntervenantsInterventions(): void
    {
        $destination = $this->destination();

        DB::connection('legacy')->statement(<<<SQL
            INSERT INTO `{$destination}`.`intervenants_interventions`
                (id, intervenant_id, intervention_id,
                 duree_bureau_minutes, duree_site_minutes, created_at, updated_at)
            SELECT
                id_intervenant_tache,
                NULL,
                id_intervention_fk,
                COALESCE(ROUND(TIME_TO_SEC(temps_intervention_bureau) / 60), 0),
                COALESCE(ROUND(TIME_TO_SEC(temps_intervention_site) / 60), 0),
                NOW(),
                NOW()
            FROM t97_intervenant_tache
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
     * Les fichiers joints ne sont pas importés, volontairement : spatie/laravel-medialibrary
     * ne crée pas de media sans fichier réel (liens cassés), et `_demande_intervention_fichier/`
     * et `_intervention_fichier/` sont vides en dev. Les lignes de métadonnées sont comptées
     * et signalées.
     */
    private function afficherAvertissementFichiersJoints(): void
    {
        $fichiersDemandes = (int) DB::connection('legacy')->table('t95_01_fichiers_joints')->count();
        $fichiersInterventions = (int) DB::connection('legacy')->table('t96_01_fichiers_joints')->count();
        $total = $fichiersDemandes + $fichiersInterventions;

        if ($total === 0) {
            return;
        }

        $this->newLine();
        $this->components->warn(\sprintf(
            '%d fichiers joints ignorés : aucun fichier physique disponible dans ce jeu de dev — à reprendre en Phase 12 avec les fichiers réels.',
            $total,
        ));

        $this->line(\sprintf(
            '  - t95_01_fichiers_joints (demandes) : %d ligne(s) de métadonnées, répertoire `_demande_intervention_fichier/` vide.',
            $fichiersDemandes,
        ));
        $this->line(\sprintf(
            '  - t96_01_fichiers_joints (interventions) : %d ligne(s) de métadonnées, répertoire `_intervention_fichier/` vide.',
            $fichiersInterventions,
        ));
        $this->line('  - Aucune ligne `media` créée : la media library exige un fichier réel, des métadonnées seules donneraient des liens cassés.');
    }

    /**
     * Contrôle visuel de l'encodage : affiche des lignes accentuées legacy face à leur valeur
     * importée. La source est lue en HEX() puis décodée en PHP, indépendamment du charset de session.
     */
    private function controleVisuel(): void
    {
        $this->newLine();
        $this->components->info('Contrôle visuel des champs accentués (source legacy vs. destination) :');

        $this->comparerEchantillon('t19_objets_compte_rendu', 'id_objet_compte_rendu', 'designation', 'objets_compte_rendu', 'libelle');
        $this->comparerEchantillon('t95_demande_intervention', 'id_demande_tache', 'titre', 'demandes_interventions', 'titre');
        $this->comparerEchantillon('t95_demande_intervention', 'id_demande_tache', 'description_tache', 'demandes_interventions', 'description');
        $this->comparerEchantillon('t96_intervention', 'id_intervention', 'compte_rendu', 'interventions', 'compte_rendu');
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
            array_map(function (stdClass $ligne) use ($valeursImportees): array {
                $legacy = $ligne->valeur_hex === null
                    ? null
                    : mb_convert_encoding((string) hex2bin((string) $ligne->valeur_hex), 'UTF-8', 'ISO-8859-1');

                // Les textes longs (description, compte-rendu) sont tronqués :
                // le contrôle porte sur le rendu des caractères accentués, pas
                // sur la relecture intégrale du contenu.
                return [
                    $ligne->id,
                    mb_substr((string) $legacy, 0, 60),
                    mb_substr((string) ($valeursImportees[$ligne->id] ?? '—'), 0, 60),
                ];
            }, $lignes),
        );
    }
}
