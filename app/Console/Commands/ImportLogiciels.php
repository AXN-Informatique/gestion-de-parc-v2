<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Concerns\RattacheParametresSimples;
use App\Enums\TypeParametreSimple;
use App\Models\ClientLogiciel;
use App\Models\Logiciel;
use App\Services\Legacy\LegacyEncrypter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use stdClass;

/**
 * Import des données legacy du domaine « Logiciels & licences » (gestion-de-parc)
 * vers les tables logiciels/clients_logiciels/postes_clients_logiciels
 * (Phase 5, doc/migration-laravel/00-plan-migration.md du dépôt gestion-de-parc).
 *
 * `logiciels` et `clients_logiciels` passent par Eloquent (`forceCreate`) :
 * `clients_logiciels.commentaires` doit être déchiffré (legacy) puis re-chiffré
 * via le cast `'encrypted'` du modèle. `postes_clients_logiciels` (pivot pur) est
 * un INSERT...SELECT SQL natif, comme la Phase 1.
 */
#[Signature('logiciels:import {--fresh : Vide les tables de destination avant import}')]
#[Description('Importe les données legacy des logiciels, licences client et de leur association aux postes')]
class ImportLogiciels extends Command
{
    use RattacheParametresSimples;

    /**
     * @var array<int, string>
     */
    private const array TABLES = [
        'logiciels',
        'clients_logiciels',
        'postes_clients_logiciels',
    ];

    private LegacyEncrypter $encrypter;

    /**
     * @var array<int, string>
     */
    private array $avertissementsDechiffrement = [];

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
                'Table(s) déjà peuplée(s) : %s. Relancez avec --fresh pour les vider avant réimport.',
                implode(', ', $tablesNonVides),
            ));

            return Command::FAILURE;
        }

        if ($this->option('fresh')) {
            Schema::disableForeignKeyConstraints();

            foreach (array_reverse(self::TABLES) as $table) {
                DB::table($table)->truncate();
            }

            Schema::enableForeignKeyConstraints();
        }

        $this->encrypter = LegacyEncrypter::fromConfig();

        $this->importerLogiciels();
        $this->importerClientsLogiciels();
        $this->importerPostesClientsLogiciels();

        $this->afficherComptages();
        $this->afficherAvertissementsDechiffrement();
        $this->controleVisuel();

        $this->components->info('Import des logiciels terminé.');

        return Command::SUCCESS;
    }

    private function text(?string $valeur): ?string
    {
        if ($valeur === null) {
            return null;
        }

        return mb_convert_encoding($valeur, 'UTF-8', 'ISO-8859-1');
    }

    /**
     * Déchiffre en tolérant une donnée corrompue isolée (leçon de la Phase 3 :
     * un champ chiffré peut contenir autre chose qu'un chiffré valide, valeur
     * d'origine alors irrécupérable — mise à `null`, avertissement affiché).
     */
    private function decrypterTolerant(string $table, int $id, string $champ, ?string $valeur): ?string
    {
        try {
            return $this->encrypter->decrypt($valeur);
        } catch (RuntimeException $runtimeException) {
            $this->avertissementsDechiffrement[] = "{$table} #{$id}.{$champ} : {$runtimeException->getMessage()}";

            return null;
        }
    }

    private function importerLogiciels(): void
    {
        DB::connection('legacy')->table('t08_logiciel')
            ->chunkById(200, function ($lignes): void {
                foreach ($lignes as $ligne) {
                    Logiciel::query()->forceCreate([
                        'id' => $ligne->id_logiciel,
                        'editeur_id' => $this->idParametre(TypeParametreSimple::EditeurLogiciel, $ligne->id_editeur_fk),
                        'nom' => $this->text($ligne->nom_logiciel),
                        'description' => $this->text($ligne->description),
                        // L'indicateur d'activité du legacy est devenu un archivage.
                        'deleted_at' => $ligne->t08_actif === 1 ? null : now(),
                    ]);
                }
            }, 'id_logiciel');
    }

    private function importerClientsLogiciels(): void
    {
        DB::connection('legacy')->table('t01_08_client_logiciel')
            ->chunkById(200, function ($lignes): void {
                foreach ($lignes as $ligne) {
                    ClientLogiciel::query()->forceCreate([
                        'id' => $ligne->id_client_logiciel,
                        'client_id' => $ligne->id_client_fk,
                        'logiciel_id' => $ligne->id_logiciel_fk,
                        'numero_serie' => $this->text($ligne->num_serie),
                        'date_achat' => $ligne->date_achat === '0000-00-00' ? null : $ligne->date_achat,
                        'type_licence_id' => $this->idParametre(TypeParametreSimple::TypeLicence, $ligne->id_type_licence_fk),
                        'nombre_licences' => $ligne->nb_licence_poste,
                        'commentaires' => $this->text($this->decrypterTolerant('clients_logiciels', $ligne->id_client_logiciel, 'commentaires', $ligne->commentaires)),
                        // L'indicateur d'activité du legacy est devenu un archivage.
                        'deleted_at' => $ligne->t01_08_actif === 1 ? null : now(),
                    ]);
                }
            }, 'id_client_logiciel');
    }

    /**
     * Pivot pur (legacy `t03_08_poste_logiciel`) : données purement numériques,
     * INSERT...SELECT SQL natif comme la Phase 1.
     */
    private function importerPostesClientsLogiciels(): void
    {
        $destination = (string) config('database.connections.mysql.database');

        DB::connection('legacy')->statement(<<<SQL
            INSERT INTO `{$destination}`.`postes_clients_logiciels` (poste_id, client_logiciel_id)
            SELECT id_poste_fk, id_client_logiciel_fk
            FROM t03_08_poste_logiciel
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

    private function afficherAvertissementsDechiffrement(): void
    {
        if ($this->avertissementsDechiffrement === []) {
            return;
        }

        $this->newLine();
        $this->components->warn(\sprintf(
            '%d champ(s) chiffré(s) indéchiffrable(s) mis à NULL (donnée legacy corrompue) :',
            \count($this->avertissementsDechiffrement),
        ));

        foreach ($this->avertissementsDechiffrement as $avertissement) {
            $this->line('  - '.$avertissement);
        }
    }

    private function controleVisuel(): void
    {
        $this->newLine();
        $this->components->info('Contrôle visuel des champs accentués (source legacy vs. destination) :');

        $this->comparerEchantillon('t08_logiciel', 'id_logiciel', 'nom_logiciel', 'logiciels', 'nom');
        $this->comparerEchantillon('t01_08_client_logiciel', 'id_client_logiciel', 'num_serie', 'clients_logiciels', 'numero_serie');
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
