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
 * Import des données legacy du domaine « Demandes d'intervention & interventions »
 * (gestion-de-parc) vers les tables objets_compte_rendu/demandes_interventions/
 * interventions/intervenants_interventions (Phase 7, doc/migration-laravel/
 * 00-plan-migration.md du dépôt gestion-de-parc).
 *
 * Dépend des Phases 1 (référentiel), 2 (clients, services, sites), 3 (postes),
 * 4 (imprimantes, éléments réseau/télécom) et 5 (clients_logiciels) déjà
 * importées : les id legacy y ayant été préservés à l'identique, les FK de
 * `t95_demande_intervention` et `t96_intervention` sont reprises sans mapping.
 *
 * **100 % SQL natif**, contrairement aux Phases 2 à 6 : aucune colonne de ce
 * domaine n'est chiffrée côté legacy (vérifié par recherche des appels
 * `encrypt()`/`decrypt()` dans `clt_tache.php` et les fichiers associés), il n'y
 * a donc rien qui doive transiter par les casts Eloquent. Tout passe par des
 * INSERT ... SELECT, comme la Phase 1 — ni `forceCreate`, ni boucle PHP.
 *
 * Encodage (section « Encodage » du plan de migration) : lecture via la
 * connexion `legacy`, déclarée explicitement en latin1, et chaque colonne texte
 * passe par CONVERT(... USING utf8mb4), effectué nativement par MySQL. Les deux
 * bases vivant sur le même serveur, l'INSERT ... SELECT qualifie directement la
 * base de destination.
 *
 * Durées : toutes les colonnes TIME du legacy deviennent des entiers minutes
 * (`ROUND(TIME_TO_SEC(...) / 60)`). Les valeurs négatives (régularisations, ex.
 * `-95:15:00`) et la valeur saturée `838:59:59` du type TIME sont converties
 * correctement, ce qui a été vérifié sur les données réelles avant écriture de
 * cette commande (-5715 et 50340 minutes respectivement).
 *
 * Fichiers joints (`t95_01_fichiers_joints`, 568 lignes ; `t96_01_fichiers_joints`,
 * 851 lignes) : volontairement NON importés, cf. afficherAvertissementFichiersJoints().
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
            $this->importerObjetsCompteRendu();
            $this->importerDemandesInterventions();
            $this->importerInterventions();
            $this->importerIntervenantsInterventions();
        });

        $this->afficherComptages();
        $this->controleVisuel();
        $this->afficherAvertissementFichiersJoints();

        $this->components->info('Import des demandes d’intervention et interventions terminé.');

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
     * Nom de classe échappé pour insertion dans un littéral SQL.
     *
     * `elementable_type` stocke le nom de classe complet (le projet n'utilise pas
     * de morphMap). Les antislashs doivent donc être doublés dans la chaîne SQL,
     * et la valeur est dérivée de la classe elle-même plutôt qu'écrite en dur :
     * un renommage de modèle se répercute ici sans oubli.
     */
    private function classeSql(string $classe): string
    {
        return addslashes($classe);
    }

    /**
     * Référentiel client des objets de compte-rendu (legacy
     * `t19_objets_compte_rendu`, 5 lignes). Importé en premier : `interventions`
     * le référence.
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
     * Demandes d'intervention (legacy `t95_demande_intervention`, 46021 lignes).
     *
     * Trois transformations notables, toutes faisables en SQL :
     *
     * 1. Les quatre FK exclusives deviennent la relation polymorphique
     *    `elementable` : le type est déduit par un CASE, l'identifiant par un
     *    COALESCE. L'exclusivité a été vérifiée sur les données réelles (aucune
     *    ligne avec deux FK renseignées), le COALESCE ne masque donc rien.
     * 2. `validation_adm_client` (0 = non lue, 1 = validée, 2 = refusée) devient
     *    le booléen tri-état `validee_par_administrateur` (NULL/true/false).
     *    Correction du 2026-09-23 : la version précédente mappait 0 ET 2 sur
     *    `false`, faisant passer 8525 demandes « non lues » pour « refusées ».
     * 3. `probleme` (→ `objet`) est normalisé : 56 lignes stockent
     *    « Pr&eacute;ventif » au lieu de « Préventif ». Le remplacement se fait
     *    AVANT la conversion de charset, avec un littéral `_latin1 0xE9`
     *    explicite — écrire « é » directement dans la requête l'enverrait en
     *    UTF-8 sur une connexion latin1 et produirait « Ã© ».
     *    Les champs de texte libre (`titre`, `description_tache`, `compte_rendu`)
     *    contiennent aussi des entités HTML (771 et 841 lignes) mais ne sont PAS
     *    normalisés : sur du texte libre, un remplacement aveugle risquerait
     *    d'altérer un contenu légitime. C'est un nettoyage de données à traiter
     *    pour lui-même, pas en passant.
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
     * Comptes-rendus d'intervention (legacy `t96_intervention`, 54466 lignes).
     *
     * `temps_intervention` (total legacy) n'est pas repris : c'est désormais un
     * accessor (Intervention::dureeTotaleMinutes()), recalculé depuis les temps
     * par intervenant et le temps de trajet.
     *
     * `date_mail`/`destinataires_mail` sont déclarés NOT NULL côté legacy mais
     * portent en réalité la zero-date '0000-00-00' et une chaîne vide sur 50670
     * lignes sur 54466. Ils sont ramenés à NULL : la comparaison passe par
     * CAST(... AS CHAR), une comparaison directe de DATE à '0000-00-00' étant
     * rejetée par le sql_mode strict de la session.
     *
     * `id_cm_fk` est recopié brut dans `contrat_maintenance_id`, colonne sans
     * contrainte de clé étrangère : `contrats_maintenance` relève de la Phase 8
     * (49131 lignes sur 54466 sont concernées, elles resteront valides, les id
     * legacy étant préservés à l'identique par toutes les phases).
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
     * Temps passé par intervenant (legacy `t97_intervenant_tache`, 58343 lignes).
     *
     * `intervenant_id` est forcé à NULL : `id_intervenant_fk` référence
     * `t98_intervenant` (106 membres du personnel AXN), qu'aucune phase
     * n'importe dans `users` — même limite que `clients.intervenant_validateur_id`
     * (Phase 2) et que `created_by`/`updated_by` (Phase 6).
     *
     * Les lignes sont importées malgré tout : les durées restent des données
     * réelles, nécessaires au calcul de Intervention::dureeTotaleMinutes(). Seul
     * le rattachement nominatif est perdu, et il sera récupérable plus tard à
     * partir de `t97_intervenant_tache.id_intervenant_fk`, l'id legacy de la
     * ligne étant lui aussi préservé.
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
     * Les fichiers joints du domaine ne sont pas importés, et c'est délibéré.
     *
     * spatie/laravel-medialibrary ne sait pas créer un media sans fichier réel :
     * importer les seules métadonnées produirait des lignes `media` pointant vers
     * des fichiers inexistants, donc des liens de téléchargement cassés et un
     * état plus difficile à rattraper qu'une absence franche.
     *
     * Or ce dépôt de développement ne contient aucun fichier physique pour ce
     * domaine : `_demande_intervention_fichier/` et `_intervention_fichier/` sont
     * vides (contrairement à `_procedure_fichier/` en Phase 6, qui portait un
     * échantillon de 181 fichiers). Les lignes de métadonnées sont donc comptées
     * et signalées, pas importées.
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
