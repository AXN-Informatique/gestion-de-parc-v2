<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Procedure;
use App\Services\Legacy\LegacyEncrypter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use stdClass;

/**
 * Import des données legacy du domaine « Procédures documentaires »
 * (gestion-de-parc) vers `procedures` (Phase 6, doc/migration-laravel/
 * 00-plan-migration.md du dépôt gestion-de-parc).
 *
 * Deux étapes : import des fiches (`t16_procedure`, déchiffrement de `description`
 * puis re-chiffrement via le cast `'encrypted'`), puis rattachement des fichiers
 * joints (`t16_01_fichiers_joints`) à la collection media `fichiers-joints`.
 *
 * Fichiers physiques : `_procedure_fichier/` n'est pas accessible depuis le
 * conteneur gestion-parc-v2 (projet Docker séparé de gestion-de-parc). Un sous-ensemble
 * a été copié à l'avance dans `storage/app/legacy-import/procedure-fichiers/`
 * (181 fichiers sur 643 lignes `t16_01_fichiers_joints` — c'est un jeu de dev
 * partiel, pas la volumétrie de production réelle : les fichiers manquants sont
 * signalés en avertissement, pas une erreur d'import).
 */
#[Signature('procedures:import {--fresh : Vide la table de destination avant import}')]
#[Description('Importe les procédures et leurs fichiers joints depuis le legacy')]
class ImportProcedures extends Command
{
    private const string DOSSIER_FICHIERS_SOURCE = 'legacy-import/procedure-fichiers';

    private LegacyEncrypter $encrypter;

    /**
     * @var array<int, string>
     */
    private array $avertissementsDechiffrement = [];

    /**
     * @var array<int, string>
     */
    private array $fichiersManquants = [];

    public function handle(): int
    {
        if (! Schema::hasTable('procedures')) {
            $this->components->error("Table absente : procedures. Lancez d'abord php artisan migrate.");

            return Command::FAILURE;
        }

        if (DB::table('procedures')->exists() && ! $this->option('fresh')) {
            $this->components->error('Table déjà peuplée. Relancez avec --fresh pour la vider avant réimport.');

            return Command::FAILURE;
        }

        if ($this->option('fresh')) {
            DB::table('media')->where('model_type', Procedure::class)->delete();
            DB::table('procedures')->delete();
        }

        $this->encrypter = LegacyEncrypter::fromConfig();

        $this->importerProcedures();
        $this->importerFichiersJoints();

        $this->afficherComptages();
        $this->afficherAvertissements();
        $this->controleVisuel();

        $this->components->info('Import des procédures terminé.');

        return Command::SUCCESS;
    }

    private function text(?string $valeur): ?string
    {
        if ($valeur === null) {
            return null;
        }

        return mb_convert_encoding($valeur, 'UTF-8', 'ISO-8859-1');
    }

    private function decrypterTolerant(int $id, string $champ, ?string $valeur): ?string
    {
        try {
            return $this->encrypter->decrypt($valeur);
        } catch (RuntimeException $runtimeException) {
            $this->avertissementsDechiffrement[] = "procedure #{$id}.{$champ} : {$runtimeException->getMessage()}";

            return null;
        }
    }

    private function importerProcedures(): void
    {
        DB::connection('legacy')->table('t16_procedure')
            ->chunkById(200, function ($lignes): void {
                foreach ($lignes as $ligne) {
                    Procedure::query()->forceCreate([
                        'id' => $ligne->id_procedure,
                        'client_id' => $ligne->id_client_fk,
                        'titre' => $this->text($ligne->titre_procedure) ?? '',
                        'description' => $this->text($this->decrypterTolerant($ligne->id_procedure, 'description', $ligne->description)),
                        'visible_client' => $ligne->visible_client === '1',
                        'date_creation' => $ligne->date_creation === '0000-00-00' ? null : $ligne->date_creation,
                        'date_revision' => $ligne->date_revision,
                    ]);
                }
            }, 'id_procedure');
    }

    private function importerFichiersJoints(): void
    {
        $dossierSource = storage_path('app/'.self::DOSSIER_FICHIERS_SOURCE);

        DB::connection('legacy')->table('t16_01_fichiers_joints')
            ->orderBy('id_fichier')
            ->chunkById(200, function ($lignes) use ($dossierSource): void {
                foreach ($lignes as $ligne) {
                    $chemins = glob($dossierSource.'/'.$ligne->id_fichier.'.*');

                    if ($chemins === [] || $chemins === false) {
                        $this->fichiersManquants[] = \sprintf(
                            'fichier #%d (procédure #%d, "%s") : absent de %s',
                            $ligne->id_fichier,
                            $ligne->id_procedure_fk,
                            $this->text($ligne->titre_fichier),
                            self::DOSSIER_FICHIERS_SOURCE,
                        );

                        continue;
                    }

                    $procedure = Procedure::find($ligne->id_procedure_fk);

                    if ($procedure === null) {
                        $this->fichiersManquants[] = \sprintf(
                            'fichier #%d : procédure #%d introuvable',
                            $ligne->id_fichier,
                            $ligne->id_procedure_fk,
                        );

                        continue;
                    }

                    $procedure->addMedia($chemins[0])
                        ->preservingOriginal()
                        ->usingName($this->text($ligne->titre_fichier) ?? '')
                        ->usingFileName($this->text($ligne->nom_fichier) ?? basename((string) $chemins[0]))
                        ->withCustomProperties([
                            'titre' => $this->text($ligne->titre_fichier),
                            'date_revision' => $ligne->date_revision,
                        ])
                        ->toMediaCollection(Procedure::COLLECTION_FICHIERS_JOINTS);
                }
            }, 'id_fichier');
    }

    private function afficherComptages(): void
    {
        $this->table(
            ['Table', 'Lignes importées'],
            [
                ['procedures', DB::table('procedures')->count()],
                ['media (fichiers-joints)', DB::table('media')->where('model_type', Procedure::class)->count()],
            ],
        );
    }

    private function afficherAvertissements(): void
    {
        if ($this->avertissementsDechiffrement !== []) {
            $this->newLine();
            $this->components->warn(\sprintf(
                '%d champ(s) chiffré(s) indéchiffrable(s) mis à NULL (donnée legacy corrompue) :',
                \count($this->avertissementsDechiffrement),
            ));

            foreach ($this->avertissementsDechiffrement as $avertissement) {
                $this->line('  - '.$avertissement);
            }
        }

        if ($this->fichiersManquants !== []) {
            $this->newLine();
            $this->components->warn(\sprintf(
                '%d fichier(s) joint(s) non rattaché(s) (jeu de dev partiel — 181 fichiers physiques présents sur 643 lignes) :',
                \count($this->fichiersManquants),
            ));

            foreach (\array_slice($this->fichiersManquants, 0, 10) as $avertissement) {
                $this->line('  - '.$avertissement);
            }

            if (\count($this->fichiersManquants) > 10) {
                $this->line('  ... et '.(\count($this->fichiersManquants) - 10).' de plus.');
            }
        }
    }

    private function controleVisuel(): void
    {
        $this->newLine();
        $this->components->info('Contrôle visuel des champs accentués (source legacy vs. destination) :');

        $lignes = DB::connection('legacy')->select(<<<'SQL'
            SELECT id_procedure AS id, HEX(titre_procedure) AS valeur_hex
            FROM t16_procedure
            WHERE titre_procedure REGEXP '[\\x80-\\xff]'
            LIMIT 3
            SQL);

        if ($lignes === []) {
            return;
        }

        $ids = array_column($lignes, 'id');

        $valeursImportees = DB::table('procedures')->whereIn('id', $ids)->pluck('titre', 'id');

        $this->table(
            ['id', 'Legacy (t16_procedure.titre_procedure)', 'Importé (procedures.titre)'],
            array_map(function (stdClass $ligne) use ($valeursImportees): array {
                $legacy = mb_convert_encoding((string) hex2bin((string) $ligne->valeur_hex), 'UTF-8', 'ISO-8859-1');

                return [$ligne->id, $legacy, $valeursImportees[$ligne->id] ?? '—'];
            }, $lignes),
        );
    }
}
