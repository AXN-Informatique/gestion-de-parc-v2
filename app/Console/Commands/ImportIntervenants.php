<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use stdClass;

/**
 * Import du personnel AXN (`t98_intervenant`) dans `users`, et backfill de
 * `clients.intervenant_validateur_id`, `procedures.created_by`/`updated_by` et
 * `intervenants_interventions.intervenant_id`.
 *
 * Comptes volontairement inutilisables (mot de passe aléatoire, aucun rôle) : l'import ne
 * comble que des clés étrangères. Toutes les lignes sont importées, anomalies comprises.
 *
 * L'id legacy n'est pas repris comme `users.id` (collision avec les comptes réels) :
 * la correspondance passe par `legacy_intervenant_id`. `username`/`email` sont uniques
 * (voir `genererUsername()` et `genererEmail()`).
 */
#[Signature('intervenants:import {--fresh : Vide les lignes déjà importées avant réimport}')]
#[Description('Importe le personnel AXN legacy (t98_intervenant) dans users et backfille les FK historiques dépendantes')]
class ImportIntervenants extends Command
{
    /** @var array<string, true> */
    private array $usernamesUtilises = [];

    /** @var array<string, true> */
    private array $emailsUtilises = [];

    public function handle(): int
    {
        if (! Schema::hasColumn('users', 'legacy_intervenant_id')) {
            $this->components->error("Colonne absente : users.legacy_intervenant_id. Lancez d'abord php artisan migrate.");

            return self::FAILURE;
        }

        $dejaImporte = User::withTrashed()->whereNotNull('legacy_intervenant_id')->exists();

        if ($dejaImporte && ! $this->option('fresh')) {
            $this->components->error(
                'Des intervenants sont déjà importés. Relancez avec --fresh pour les vider avant réimport '.
                '(jamais de réimport sans vider, sous peine de doublons).',
            );

            return self::FAILURE;
        }

        if ($dejaImporte) {
            // Les FK des colonnes backfillées bloquent forceDelete() : les remettre à NULL
            // d'abord (`procedures.created_by` n'a pas de `nullOnDelete()`).
            $this->devierLesBackfillsAvantSuppression();

            // forceDelete() : repart propre même si deleted_at est déjà posé
            // (comptes inactifs côté legacy). Ne touche jamais les comptes sans
            // legacy_intervenant_id (axn, admin, pipeline-test).
            User::withTrashed()->whereNotNull('legacy_intervenant_id')->forceDelete();
        }

        $this->chargerIdentifiantsExistants();

        $this->importerIntervenants();

        $this->backfillerValidateursClients();
        $this->backfillerAuteursProcedures();
        $this->backfillerIntervenantsInterventions();

        $this->afficherComptages();
        $this->controleVisuel();

        $this->components->info('Import des intervenants terminé.');

        return self::SUCCESS;
    }

    /**
     * Remet à NULL les colonnes backfillées sur les seules lignes liées à un user importé,
     * avant `forceDelete()` (les FK ne sont pas toutes en `nullOnDelete()`).
     */
    private function devierLesBackfillsAvantSuppression(): void
    {
        $idsImportes = User::withTrashed()->whereNotNull('legacy_intervenant_id')->pluck('id');

        DB::table('clients')->whereIn('intervenant_validateur_id', $idsImportes)
            ->update(['intervenant_validateur_id' => null]);

        DB::table('procedures')->whereIn('created_by', $idsImportes)
            ->update(['created_by' => null]);

        DB::table('procedures')->whereIn('updated_by', $idsImportes)
            ->update(['updated_by' => null]);

        DB::table('intervenants_interventions')->whereIn('intervenant_id', $idsImportes)
            ->update(['intervenant_id' => null]);
    }

    /**
     * Pré-charge les username/email des comptes existants pour détecter les collisions
     * avec les nouveaux comptes.
     */
    private function chargerIdentifiantsExistants(): void
    {
        User::withTrashed()->whereNull('legacy_intervenant_id')->get(['username', 'email'])
            ->each(function (User $user): void {
                $this->usernamesUtilises[$user->username] = true;
                $this->emailsUtilises[$user->email] = true;
            });
    }

    /**
     * Convertit un texte legacy ISO-8859-1 en UTF-8, jamais de conversion implicite.
     */
    private function text(?string $valeur): ?string
    {
        if ($valeur === null) {
            return null;
        }

        return mb_convert_encoding($valeur, 'UTF-8', 'ISO-8859-1');
    }

    private function importerIntervenants(): void
    {
        DB::connection('legacy')->table('t98_intervenant')
            ->orderBy('id_intervenant')
            ->chunkById(50, function ($lignes): void {
                foreach ($lignes as $ligne) {
                    User::query()->forceCreate([
                        'legacy_intervenant_id' => $ligne->id_intervenant,
                        'username' => $this->genererUsername($ligne),
                        'email' => $this->genererEmail($ligne),
                        'password' => Hash::make(Str::random(40)),
                        'firstname' => $this->text($ligne->prenom),
                        'lastname' => $this->text($ligne->nom),
                        'is_super_admin' => false,
                        'deleted_at' => ((int) $ligne->actif_axn) === 1 ? null : now(),
                    ]);
                }
            }, 'id_intervenant');
    }

    /**
     * `login` legacy si non vide et disponible, sinon `intervenant-{id}` (déterministe,
     * unique, reconnaissable comme non communiqué).
     */
    private function genererUsername(stdClass $ligne): string
    {
        $login = $this->text($ligne->login);

        if ($login !== null && $login !== '' && ! isset($this->usernamesUtilises[$login])) {
            $this->usernamesUtilises[$login] = true;

            return $login;
        }

        $repli = $login !== null && $login !== ''
            ? $login.'-'.$ligne->id_intervenant
            : 'intervenant-'.$ligne->id_intervenant;

        $this->usernamesUtilises[$repli] = true;

        return $repli;
    }

    /**
     * `mail` legacy si non vide et disponible, sinon un placeholder déterministe et unique.
     * Couvre les mails vides, les doublons connus et la collision avec `pipeline-test@axn.local`.
     */
    private function genererEmail(stdClass $ligne): string
    {
        $mail = $this->text($ligne->mail);

        if ($mail !== null && $mail !== '' && ! isset($this->emailsUtilises[$mail])) {
            $this->emailsUtilises[$mail] = true;

            return $mail;
        }

        $repli = 'intervenant-'.$ligne->id_intervenant.'@invalide.axn.fr';

        $this->emailsUtilises[$repli] = true;

        return $repli;
    }

    /**
     * Base de destination, pour qualifier les tables cibles sur la connexion `legacy`
     * (même patron que ImportInterventions::destination()).
     */
    private function destination(): string
    {
        return (string) config('database.connections.mysql.database');
    }

    /**
     * `clients.intervenant_validateur_id` depuis `t01_client.id_tech_validation`
     * (garde `IS NULL` pour l'idempotence).
     */
    private function backfillerValidateursClients(): void
    {
        $destination = $this->destination();

        DB::connection('legacy')->statement(<<<SQL
            UPDATE `{$destination}`.`clients` c
            JOIN `t01_client` t ON c.id = t.id_client
            JOIN `{$destination}`.`users` u ON u.legacy_intervenant_id = t.id_tech_validation
            SET c.intervenant_validateur_id = u.id
            WHERE t.id_tech_validation IS NOT NULL
              AND c.intervenant_validateur_id IS NULL
            SQL);
    }

    /**
     * `procedures.created_by`/`updated_by` depuis `t16_procedure.id_intervenant_fk_createur`/
     * `id_intervenant_fk_modificateur`, en deux requêtes (le modificateur n'est pas toujours renseigné).
     */
    private function backfillerAuteursProcedures(): void
    {
        $destination = $this->destination();

        DB::connection('legacy')->statement(<<<SQL
            UPDATE `{$destination}`.`procedures` p
            JOIN `t16_procedure` t ON p.id = t.id_procedure
            JOIN `{$destination}`.`users` u ON u.legacy_intervenant_id = t.id_intervenant_fk_createur
            SET p.created_by = u.id
            WHERE p.created_by IS NULL
            SQL);

        DB::connection('legacy')->statement(<<<SQL
            UPDATE `{$destination}`.`procedures` p
            JOIN `t16_procedure` t ON p.id = t.id_procedure
            JOIN `{$destination}`.`users` u ON u.legacy_intervenant_id = t.id_intervenant_fk_modificateur
            SET p.updated_by = u.id
            WHERE t.id_intervenant_fk_modificateur IS NOT NULL
              AND p.updated_by IS NULL
            SQL);
    }

    /**
     * `intervenants_interventions.intervenant_id` depuis `t97_intervenant_tache.id_intervenant_fk`,
     * par jointure directe sur l'id préservé par ImportInterventions.
     */
    private function backfillerIntervenantsInterventions(): void
    {
        $destination = $this->destination();

        DB::connection('legacy')->statement(<<<SQL
            UPDATE `{$destination}`.`intervenants_interventions` ii
            JOIN `t97_intervenant_tache` t97 ON ii.id = t97.id_intervenant_tache
            JOIN `{$destination}`.`users` u ON u.legacy_intervenant_id = t97.id_intervenant_fk
            SET ii.intervenant_id = u.id
            WHERE ii.intervenant_id IS NULL
            SQL);
    }

    private function afficherComptages(): void
    {
        $this->table(
            ['Élément', 'Lignes'],
            [
                ['users importés (legacy_intervenant_id non nul)', User::withTrashed()->whereNotNull('legacy_intervenant_id')->count()],
                ['clients.intervenant_validateur_id renseigné', DB::table('clients')->whereNotNull('intervenant_validateur_id')->count()],
                ['procedures.created_by renseigné', DB::table('procedures')->whereNotNull('created_by')->count()],
                ['procedures.updated_by renseigné', DB::table('procedures')->whereNotNull('updated_by')->count()],
                ['intervenants_interventions.intervenant_id renseigné', DB::table('intervenants_interventions')->whereNotNull('intervenant_id')->count()],
            ],
        );
    }

    /**
     * Contrôle visuel de l'encodage : affiche des lignes accentuées legacy face à leur valeur importée.
     */
    private function controleVisuel(): void
    {
        $this->newLine();
        $this->components->info('Contrôle visuel des champs accentués (source legacy vs. destination) :');

        $lignes = DB::connection('legacy')->select(<<<'SQL'
            SELECT id_intervenant AS id, HEX(nom) AS nom_hex, HEX(prenom) AS prenom_hex
            FROM t98_intervenant
            WHERE nom REGEXP '[\\x80-\\xff]' OR prenom REGEXP '[\\x80-\\xff]'
            LIMIT 5
            SQL);

        if ($lignes === []) {
            return;
        }

        $ids = array_column($lignes, 'id');

        $importes = User::withTrashed()
            ->whereIn('legacy_intervenant_id', $ids)
            ->get(['legacy_intervenant_id', 'firstname', 'lastname'])
            ->keyBy('legacy_intervenant_id');

        $this->table(
            ['id', 'Legacy (nom prenom)', 'Importé (lastname firstname)'],
            array_map(function (stdClass $ligne) use ($importes): array {
                $nomLegacy = $ligne->nom_hex === null ? null : mb_convert_encoding((string) hex2bin((string) $ligne->nom_hex), 'UTF-8', 'ISO-8859-1');
                $prenomLegacy = $ligne->prenom_hex === null ? null : mb_convert_encoding((string) hex2bin((string) $ligne->prenom_hex), 'UTF-8', 'ISO-8859-1');

                $importe = $importes->get($ligne->id);

                return [
                    $ligne->id,
                    trim($nomLegacy.' '.$prenomLegacy),
                    $importe !== null ? trim($importe->lastname.' '.$importe->firstname) : '—',
                ];
            }, $lignes),
        );
    }
}
