<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\Service;
use App\Models\Site;
use App\Models\Utilisateur;
use App\Services\Legacy\LegacyEncrypter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use stdClass;

/**
 * Import des données legacy du domaine « Clients & annuaire » (gestion-de-parc)
 * vers les tables clients/services/sites/utilisateurs (Phase 2, doc/migration-laravel/
 * 00-plan-migration.md du dépôt gestion-de-parc).
 *
 * Encodage : lecture via la connexion `legacy` (config/database.php, latin1
 * explicite). Contrairement à la Phase 1 (INSERT...SELECT SQL pur), cet import
 * passe par PHP car deux transformations ne sont faisables qu'à ce niveau :
 *  - déchiffrement des champs chiffrés par l'Encrypter legacy (App\Services\Legacy\LegacyEncrypter) ;
 *  - re-chiffrement/hachage via les casts Eloquent `'hashed'`/`'encrypted'` des
 *    modèles cibles (bcrypt pour l'authentification client, `encrypted` pour
 *    l'annuaire consultable en clair par le support).
 * Chaque valeur texte lue transite donc explicitement par mb_convert_encoding
 * (ISO-8859-1 → UTF-8) avant stockage — jamais une conversion implicite.
 *
 * Identifiants : préservés à l'identique (les Phases 3+ y font référence par FK :
 * postes.client_id, etc.).
 *
 * `clients.intervenant_validateur_id` : laissé à NULL pour toutes les lignes —
 * `t01_client.id_tech_validation` référence `t98_intervenant` (106 lignes côté
 * legacy), mais aucune phase ne prévoit encore l'import du personnel AXN dans la
 * table `users` (axn/laravel-users-access). Sans cette table de correspondance,
 * mapper les id legacy vers des id `users` serait une supposition non vérifiable
 * (51 clients sur 381 concernés) — à reprendre le jour où cet import existe.
 */
#[Signature('clients:import {--fresh : Vide les tables de destination avant import}')]
#[Description("Importe les données legacy du domaine clients (clients, services, sites, utilisateurs de l'annuaire)")]
class ImportClients extends Command
{
    /**
     * Tables de destination, dans l'ordre de dépendance (FK vers `clients`, puis
     * `utilisateurs` qui dépend aussi de `services`).
     *
     * @var array<int, string>
     */
    private const array TABLES = [
        'clients',
        'services',
        'sites',
        'utilisateurs',
    ];

    private LegacyEncrypter $encrypter;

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
                'Table(s) déjà peuplée(s) : %s. Relancez avec --fresh pour les vider avant réimport (jamais de réimport sans vider, sous peine de double conversion/rehachage).',
                implode(', ', $tablesNonVides),
            ));

            return Command::FAILURE;
        }

        if ($this->option('fresh')) {
            $this->viderTables();
        }

        $this->encrypter = LegacyEncrypter::fromConfig();

        $this->importerClients();
        $this->importerServices();
        $this->importerSites();
        $this->importerUtilisateurs();

        $this->afficherComptages();
        $this->controleVisuel();

        $this->components->info('Import des clients terminé.');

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
     * Convertit un champ texte legacy (octets ISO-8859-1) en UTF-8. Jamais de
     * conversion implicite — voir la section « Encodage » du plan de migration.
     */
    private function text(?string $valeur): ?string
    {
        if ($valeur === null) {
            return null;
        }

        return mb_convert_encoding($valeur, 'UTF-8', 'ISO-8859-1');
    }

    private function importerClients(): void
    {
        DB::connection('legacy')->table('t01_client')
            ->chunkById(200, function ($lignes): void {
                foreach ($lignes as $ligne) {
                    Client::query()->forceCreate([
                        'id' => $ligne->id_client,
                        'code_prospect' => $this->text($ligne->code_prospect),
                        'raison_sociale' => $this->text($ligne->raison_sociale),
                        'adresse' => $this->text($ligne->adresse),
                        'code_postal' => $this->text($ligne->cp),
                        'ville' => $this->text($ligne->ville),
                        'telephone' => $this->text($ligne->tel),
                        'fax' => $this->text($ligne->fax),
                        'email' => $this->text($ligne->mail),
                        'site_web' => $this->text($ligne->site),
                        'identifiant_connexion' => $this->text($ligne->app_login),
                        'mot_de_passe' => $this->encrypter->decrypt($ligne->app_password),
                        'est_complexe' => (bool) $ligne->client_complexe,
                        'email_administrateur' => $this->text($ligne->mail_adm_client),
                        'identifiant_connexion_administrateur' => $this->text($ligne->app_login_adm),
                        'mot_de_passe_administrateur' => $this->encrypter->decrypt($ligne->app_password_adm),
                        'date_creation' => $ligne->date_creation,
                        'deleted_at' => $ligne->actif === '1' ? null : now(),
                        'intervenant_validateur_id' => null,
                        'date_validation' => $ligne->date_validation,
                        'email_complementaire' => $this->text($ligne->email_suppl),
                    ]);
                }
            }, 'id_client');
    }

    private function importerServices(): void
    {
        DB::connection('legacy')->table('t12_service')
            ->chunkById(200, function ($lignes): void {
                foreach ($lignes as $ligne) {
                    Service::query()->forceCreate([
                        'id' => $ligne->id_service,
                        'client_id' => $ligne->id_client_fk,
                        'nom' => $this->text($ligne->nom_service),
                        'deleted_at' => $ligne->t12_actif ? null : now(),
                    ]);
                }
            }, 'id_service');
    }

    private function importerSites(): void
    {
        DB::connection('legacy')->table('t17_site')
            ->chunkById(200, function ($lignes): void {
                foreach ($lignes as $ligne) {
                    Site::query()->forceCreate([
                        'id' => $ligne->id_site,
                        'client_id' => $ligne->id_client_fk,
                        'nom' => $this->text($ligne->nom_site),
                        'adresse' => $this->text($ligne->adresse),
                        'code_postal' => $ligne->cp === null ? null : (string) $ligne->cp,
                        'ville' => $this->text($ligne->ville),
                        'deleted_at' => $ligne->site_actif ? null : now(),
                    ]);
                }
            }, 'id_site');
    }

    private function importerUtilisateurs(): void
    {
        DB::connection('legacy')->table('t02_utilisateur')
            ->chunkById(200, function ($lignes): void {
                foreach ($lignes as $ligne) {
                    Utilisateur::query()->forceCreate([
                        'id' => $ligne->id_utilisateur,
                        'client_id' => $ligne->id_client_fk,
                        'service_id' => $ligne->id_service_fk,
                        'nom' => $this->text($ligne->nom),
                        'prenom' => $this->text($ligne->prenom),
                        'telephone' => $this->text($ligne->tel),
                        'fax' => $this->text($ligne->fax),
                        'email' => $this->text($ligne->mail),
                        // Jamais chiffrés côté legacy (juste masqués à l'affichage) —
                        // voir App\Models\Utilisateur.
                        'identifiant_session' => $this->text($ligne->login_utilisateur),
                        'identifiant_messagerie' => $this->text($ligne->nom_compte),
                        'mot_de_passe_session' => $this->text($this->encrypter->decrypt($ligne->pass_utilisateur)),
                        'email_messagerie' => $this->text($ligne->adresse_mail),
                        'mot_de_passe_messagerie' => $this->text($this->encrypter->decrypt($ligne->mot_de_passe)),
                        'alias_messagerie' => $this->text($this->encrypter->decrypt($ligne->mail_aliases)),
                        'redirections_messagerie' => $this->text($this->encrypter->decrypt($ligne->mail_redirections)),
                        'notes' => $this->text($this->encrypter->decrypt($ligne->commentaire_utilisateur)),
                        'notes_messagerie' => $this->text($this->encrypter->decrypt($ligne->commentaire_mail)),
                        'deleted_at' => $ligne->t02_actif ? null : now(),
                    ]);
                }
            }, 'id_utilisateur');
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
     * valeur en face de celle importée, pour vérification humaine.
     */
    private function controleVisuel(): void
    {
        $this->newLine();
        $this->components->info('Contrôle visuel des champs accentués (source legacy vs. destination) :');

        $this->comparerEchantillon('t01_client', 'id_client', 'raison_sociale', 'clients', 'raison_sociale');
        $this->comparerEchantillon('t01_client', 'id_client', 'ville', 'clients', 'ville');
        $this->comparerEchantillon('t02_utilisateur', 'id_utilisateur', 'nom', 'utilisateurs', 'nom');
        $this->comparerEchantillon('t17_site', 'id_site', 'nom_site', 'sites', 'nom');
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

                return [$ligne->id, $legacy, $valeursImportees[$ligne->id] ?? '—'];
            }, $lignes),
        );
    }
}
