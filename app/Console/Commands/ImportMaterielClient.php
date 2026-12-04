<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ElementReseau;
use App\Models\ElementTelecom;
use App\Models\Imprimante;
use App\Services\Legacy\LegacyEncrypter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use stdClass;

/**
 * Import legacy du domaine « Matériel spécifique client » vers imprimantes, elements_reseau
 * et elements_telecom (Phase 4).
 *
 * Même patron que `ImportPostes` : Eloquent (`forceCreate`), car `imprimantes.commentaires` et
 * `elements_reseau.caracteristiques` sont déchiffrés (legacy) puis re-chiffrés par le cast `'encrypted'`.
 */
#[Signature('materiel-client:import {--fresh : Vide les tables de destination avant import}')]
#[Description('Importe les données legacy du matériel spécifique client (imprimantes, éléments réseau, éléments télécom)')]
class ImportMaterielClient extends Command
{
    /**
     * @var array<int, string>
     */
    private const array TABLES = [
        'imprimantes',
        'elements_reseau',
        'elements_telecom',
        'postes_imprimantes',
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

                return self::FAILURE;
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

            return self::FAILURE;
        }

        if ($this->option('fresh')) {
            Schema::disableForeignKeyConstraints();

            foreach (array_reverse(self::TABLES) as $table) {
                DB::table($table)->truncate();
            }

            Schema::enableForeignKeyConstraints();
        }

        $this->encrypter = LegacyEncrypter::fromConfig();

        $this->importerImprimantes();
        $this->importerElementsReseau();
        $this->importerElementsTelecom();
        $this->importerPostesImprimantes();

        $this->afficherComptages();
        $this->afficherAvertissementsDechiffrement();
        $this->controleVisuel();

        $this->components->info('Import du matériel spécifique client terminé.');

        return self::SUCCESS;
    }

    private function text(?string $valeur): ?string
    {
        if ($valeur === null) {
            return null;
        }

        return mb_convert_encoding($valeur, 'UTF-8', 'ISO-8859-1');
    }

    /**
     * Déchiffre en tolérant une donnée corrompue isolée : valeur mise à `null` et avertissement affiché.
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

    private function importerImprimantes(): void
    {
        DB::connection('legacy')->table('t10_imprimante')
            ->chunkById(200, function ($lignes): void {
                foreach ($lignes as $ligne) {
                    Imprimante::query()->forceCreate([
                        'id' => $ligne->id_imprimante,
                        'client_id' => $ligne->id_client_fk,
                        'site_id' => $ligne->id_site_fk,
                        'modele_imprimante_id' => $ligne->id_imprimante_modele_fk,
                        'nom' => $this->text($ligne->nom_imprimante),
                        'chemin_reseau' => $this->text($ligne->chemin_reseau),
                        'numero_serie' => $this->text($ligne->num_serie),
                        'commentaires' => $this->text($this->decrypterTolerant('imprimantes', $ligne->id_imprimante, 'commentaires', $ligne->commentaires)),
                        'deleted_at' => $ligne->t10_actif === 1 ? null : now(),
                    ]);
                }
            }, 'id_imprimante');
    }

    private function importerElementsReseau(): void
    {
        DB::connection('legacy')->table('t15_element_reseau')
            ->chunkById(200, function ($lignes): void {
                foreach ($lignes as $ligne) {
                    ElementReseau::query()->forceCreate([
                        'id' => $ligne->id_element_reseau,
                        'client_id' => $ligne->id_client_fk,
                        'libelle' => $this->text($ligne->libelle_element),
                        'caracteristiques' => $this->text($this->decrypterTolerant('elements_reseau', $ligne->id_element_reseau, 'caracteristiques', $ligne->caracteristiques_element)),
                        'adresse_ip' => $this->text($ligne->adresse_ip),
                        'deleted_at' => $ligne->element_reseau_actif === 1 ? null : now(),
                    ]);
                }
            }, 'id_element_reseau');
    }

    private function importerElementsTelecom(): void
    {
        DB::connection('legacy')->table('elements_telecom')
            ->chunkById(200, function ($lignes): void {
                foreach ($lignes as $ligne) {
                    ElementTelecom::query()->forceCreate([
                        'id' => $ligne->id_element_telecom,
                        'client_id' => $ligne->id_client_fk,
                        'libelle' => $this->text($ligne->libelle_element),
                    ]);
                }
            }, 'id_element_telecom');
    }

    /**
     * Pivot poste ↔ imprimante (legacy `t03_10_poste_imprimante`) : INSERT...SELECT SQL natif.
     */
    private function importerPostesImprimantes(): void
    {
        $destination = (string) config('database.connections.mysql.database');

        DB::connection('legacy')->statement(<<<SQL
            INSERT INTO `{$destination}`.`postes_imprimantes` (poste_id, imprimante_id, est_locale, actif)
            SELECT id_poste_fk, id_imprimante_fk, locale, actif
            FROM t03_10_poste_imprimante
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

        $this->comparerEchantillon('t10_imprimante', 'id_imprimante', 'nom_imprimante', 'imprimantes', 'nom');
        $this->comparerEchantillon('t15_element_reseau', 'id_element_reseau', 'libelle_element', 'elements_reseau', 'libelle');
        $this->comparerEchantillon('elements_telecom', 'id_element_telecom', 'libelle_element', 'elements_telecom', 'libelle');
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
