<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Concerns\RattacheParametresSimples;
use App\Enums\TypeParametreSimple;
use App\Models\Poste;
use App\Services\Legacy\LegacyEncrypter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use stdClass;

/**
 * Import legacy du domaine « Postes & composants » vers postes, postes_ecrans, postes_cartes,
 * postes_peripheriques, postes_utilisateurs et postes_protocoles (Phase 3).
 *
 * Dépend des Phases 1 et 2 : les id legacy y sont préservés, les FK sont reprises sans mapping.
 * `postes` seul passe par Eloquent (`forceCreate`) : `notes`/`mot_de_passe_bios` sont déchiffrés
 * (legacy) puis re-chiffrés par le cast `'encrypted'`. Les pivots sont en INSERT...SELECT SQL.
 *
 * 12 colonnes de `t03_poste` (immobilisation comptable : `immobilise`, `prix_achat`,
 * `duree_immo`, `present`, `date_sortie`...) ne sont pas reprises : fonctionnalité supprimée
 * (décision D5). `fiche_complete` est un accessor (`Poste::ficheComplete()`).
 */
#[Signature('postes:import {--fresh : Vide les tables de destination avant import}')]
#[Description('Importe les données legacy des postes et de leurs composants (écrans, cartes, périphériques, utilisateurs, protocoles réseau)')]
class ImportPostes extends Command
{
    use RattacheParametresSimples;

    /**
     * Tables de destination, dans l'ordre de dépendance (les pivots dépendent de `postes`).
     *
     * @var array<int, string>
     */
    private const array TABLES = [
        'postes',
        'postes_ecrans',
        'postes_cartes',
        'postes_peripheriques',
        'postes_utilisateurs',
        'postes_protocoles',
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
            $this->viderTables();
        }

        $this->encrypter = LegacyEncrypter::fromConfig();

        $this->importerPostes();
        $this->importerPivot('t03_09_poste_ecran', 'postes_ecrans', 'id_ecran_fk', 'ecran_id');
        $this->importerPivot('t03_05_poste_carte', 'postes_cartes', 'id_carte_fk', 'carte_id');
        $this->importerPivot('t03_13_poste_peripherique', 'postes_peripheriques', 'id_peripherique_fk', 'peripherique_id');
        $this->importerPivot('t03_02_poste_utilisateur', 'postes_utilisateurs', 'id_utilisateur_fk', 'utilisateur_id');
        $this->importerProtocoles();

        $this->afficherComptages();
        $this->afficherAvertissementsDechiffrement();
        $this->controleVisuel();

        $this->components->info('Import des postes terminé.');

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

    private function destination(): string
    {
        return (string) config('database.connections.mysql.database');
    }

    /**
     * Convertit un texte legacy ISO-8859-1 en UTF-8, jamais de conversion implicite : un champ
     * « sûrement ASCII » peut contenir du texte accentué (ex. `app_login` : « pas d'accès »).
     */
    private function text(?string $valeur): ?string
    {
        if ($valeur === null) {
            return null;
        }

        return mb_convert_encoding($valeur, 'UTF-8', 'ISO-8859-1');
    }

    /**
     * Déchiffre une valeur legacy en tolérant une donnée corrompue isolée (ex. `t03_poste.details`
     * ligne 1029 : un simple espace, non intercepté par `LegacyEncrypter::decrypt()`) : valeur
     * mise à `null` et avertissement affiché, sans interrompre l'import.
     */
    private function decrypterTolerant(int $idPoste, string $champ, ?string $valeur): ?string
    {
        try {
            return $this->encrypter->decrypt($valeur);
        } catch (RuntimeException $runtimeException) {
            $this->avertissementsDechiffrement[] = "poste #{$idPoste}.{$champ} : {$runtimeException->getMessage()}";

            return null;
        }
    }

    private function importerPostes(): void
    {
        DB::connection('legacy')->table('t03_poste')
            ->chunkById(200, function ($lignes): void {
                foreach ($lignes as $ligne) {
                    Poste::query()->forceCreate([
                        'id' => $ligne->id_poste,
                        'client_id' => $ligne->id_client_fk,
                        'site_id' => $ligne->id_site_fk,
                        'service_id' => $ligne->id_service_fk,
                        'processeur_id' => $ligne->id_processeur_fk,
                        'frequence_processeur' => $this->text($ligne->frequence_processeur),
                        'nom' => $this->text($ligne->nom_poste),
                        'capacite_disque_dur_go' => $ligne->taille_disque_dur,
                        'capacite_memoire_mo' => $ligne->taille_memoire,
                        'type_memoire_id' => $this->idParametre(TypeParametreSimple::TypeMemoire, $ligne->id_type_memoire_fk),
                        'nombre_emplacements_memoire' => $ligne->nb_slots,
                        'nombre_emplacements_libres' => $ligne->nb_slots_libres,
                        'os_id' => $this->idParametre(TypeParametreSimple::SystemeExploitation, $ligne->id_os_fk),
                        'modele_poste_id' => $ligne->id_poste_modele_fk,
                        'numero_serie' => $this->text($ligne->num_serie),
                        'numero_serie_os' => $this->text($ligne->num_serie_os),
                        // Zero-date legacy `0000-00-00` : Carbon la lit comme une date invalide
                        // (`-0001-11-30`) que la connexion stricte refuse à l'écriture.
                        'date_achat' => $ligne->date_achat === '0000-00-00' ? null : $ligne->date_achat,
                        'duree_garantie_mois' => $ligne->duree_garantie,
                        'notes' => $this->text($this->decrypterTolerant($ligne->id_poste, 'details', $ligne->details)),
                        'mot_de_passe_bios' => $this->text($this->decrypterTolerant($ligne->id_poste, 'password_bios', $ligne->password_bios)),
                        'deleted_at' => $ligne->poste_actif === 1 ? null : now(),
                    ]);
                }
            }, 'id_poste');
    }

    /**
     * Copie un pivot pur via INSERT...SELECT natif MySQL.
     */
    private function importerPivot(
        string $tableSource,
        string $tableDestination,
        string $colonneSource,
        string $colonneDestination,
    ): void {
        $destination = $this->destination();

        DB::connection('legacy')->statement(<<<SQL
            INSERT INTO `{$destination}`.`{$tableDestination}` (poste_id, {$colonneDestination})
            SELECT id_poste_fk, {$colonneSource}
            FROM {$tableSource}
            SQL);
    }

    private function importerProtocoles(): void
    {
        $destination = $this->destination();

        DB::connection('legacy')->statement(<<<SQL
            INSERT INTO `{$destination}`.`postes_protocoles`
                (poste_id, protocole_id, adresse_ip, dhcp, nom_ordinateur, domaine, created_at, updated_at)
            SELECT
                id_poste_fk,
                {$this->sqlIdParametre(TypeParametreSimple::Protocole, 'id_protocole_fk')},
                CONVERT(NULLIF(adresse_ip, '...') USING utf8mb4),
                dhcp,
                CONVERT(nom_ordinateur USING utf8mb4),
                CONVERT(domaine USING utf8mb4),
                NOW(),
                NOW()
            FROM t03_06_poste_protocole
            SQL);
    }

    /**
     * Affiche les champs chiffrés indéchiffrables rencontrés (mis à `null`, non bloquant).
     */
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
     * Contrôle visuel de l'encodage : affiche des lignes accentuées legacy face à leur valeur importée.
     */
    private function controleVisuel(): void
    {
        $this->newLine();
        $this->components->info('Contrôle visuel des champs accentués (source legacy vs. destination) :');

        $this->comparerEchantillon('t03_poste', 'id_poste', 'nom_poste', 'postes', 'nom');
        $this->comparerEchantillonProtocoles();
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

    /**
     * `postes_protocoles` n'a pas d'id legacy préservé : échantillon par `poste_id` + `nom_ordinateur`.
     */
    private function comparerEchantillonProtocoles(): void
    {
        $lignes = DB::connection('legacy')->select(<<<'SQL'
            SELECT id_poste_fk AS poste_id, HEX(nom_ordinateur) AS valeur_hex
            FROM t03_06_poste_protocole
            WHERE nom_ordinateur REGEXP '[\\x80-\\xff]'
            LIMIT 3
            SQL);

        if ($lignes === []) {
            return;
        }

        $this->table(
            ['poste_id', 'Legacy (t03_06_poste_protocole.nom_ordinateur)', 'Importé (postes_protocoles.nom_ordinateur)'],
            array_map(function (stdClass $ligne): array {
                $legacy = mb_convert_encoding((string) hex2bin((string) $ligne->valeur_hex), 'UTF-8', 'ISO-8859-1');

                $importe = DB::table('postes_protocoles')
                    ->where('poste_id', $ligne->poste_id)
                    ->where('nom_ordinateur', $legacy)
                    ->exists();

                return [$ligne->poste_id, $legacy, $importe ? $legacy : '— non trouvé —'];
            }, $lignes),
        );
    }
}
