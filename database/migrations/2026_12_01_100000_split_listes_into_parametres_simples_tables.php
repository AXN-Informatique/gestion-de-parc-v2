<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Éclatement de la table générique `listes` (legacy `t00_liste`) en une table par
 * paramètre (voir App\Enums\TypeParametreSimple).
 *
 * Aucune donnée n'est recopiée : les identifiants repartent de 1 dans chaque
 * table, et c'est la reprise complète des données legacy (`referentiel:import
 * --fresh` puis les imports suivants) qui remplit ces tables et rattache les
 * fiches via `legacy_id`. Les clés étrangères sont donc posées sans contrôle des
 * lignes déjà présentes, appelées à être remplacées par cette reprise.
 */
return new class extends Migration
{
    /**
     * Tables créées, dans l'ordre du menu.
     *
     * @var array<int, string>
     */
    private const array TABLES = [
        'marques',
        'types_postes',
        'types_memoires',
        'systemes_exploitation',
        'technologies_imprimantes',
        'types_peripheriques',
        'protocoles',
        'editeurs_logiciels',
        'types_licences',
        'types_contrats_maintenance',
        'etats_contrats_maintenance',
        'periodicites_contrats_maintenance',
        'modes_paiement',
        'etats_taches',
    ];

    /**
     * Colonnes qui référençaient `listes`, avec leur nouvelle table cible.
     *
     * @var array<int, array{0: string, 1: string, 2: string}>
     */
    private const array REFERENCES = [
        ['ecrans', 'marque_id', 'marques'],
        ['peripheriques', 'type_id', 'types_peripheriques'],
        ['peripheriques', 'marque_id', 'marques'],
        ['modeles_imprimantes', 'marque_id', 'marques'],
        ['modeles_imprimantes', 'technologie_id', 'technologies_imprimantes'],
        ['modeles_postes', 'marque_id', 'marques'],
        ['modeles_postes', 'type_poste_id', 'types_postes'],
        ['types_postes_avec_ecran', 'type_poste_id', 'types_postes'],
        ['logiciels', 'editeur_id', 'editeurs_logiciels'],
        ['clients_logiciels', 'type_licence_id', 'types_licences'],
        ['postes', 'type_memoire_id', 'types_memoires'],
        ['postes', 'os_id', 'systemes_exploitation'],
        ['postes_protocoles', 'protocole_id', 'protocoles'],
        ['contrats_maintenance', 'type_id', 'types_contrats_maintenance'],
        ['contrats_maintenance', 'etat_id', 'etats_contrats_maintenance'],
        ['contrats_maintenance', 'periodicite_id', 'periodicites_contrats_maintenance'],
        ['contrats_maintenance', 'paiement_id', 'modes_paiement'],
        ['demandes_interventions', 'etat_id', 'etats_taches'],
    ];

    public function up(): void
    {
        foreach (self::TABLES as $nomTable) {
            Schema::create($nomTable, function (Blueprint $table): void {
                $table->id();
                // Ancien `t00_liste.id_liste`, clé de rattachement des imports.
                $table->unsignedInteger('legacy_id')->nullable()->unique();
                $table->string('libelle', 255);
                $table->integer('ordre')->default(0);
                $table->timestamps();
                $table->foreignId('created_by')->nullable()->constrained('users');
                $table->foreignId('updated_by')->nullable()->constrained('users');
                $table->softDeletes();
            });
        }

        Schema::disableForeignKeyConstraints();

        foreach (self::REFERENCES as [$nomTable, $colonne, $cible]) {
            Schema::table($nomTable, function (Blueprint $table) use ($colonne, $cible): void {
                $table->dropForeign([$colonne]);
                $table->foreign($colonne)->references('id')->on($cible)->restrictOnDelete()->restrictOnUpdate();
            });
        }

        Schema::drop('listes');

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        Schema::create('listes', function (Blueprint $table): void {
            $table->id();
            $table->string('famille', 100)->index();
            $table->string('code', 50)->nullable();
            $table->string('libelle', 255);
            $table->integer('ordre')->default(0);
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
            $table->unique(['famille', 'code']);
        });

        Schema::disableForeignKeyConstraints();

        foreach (self::REFERENCES as [$nomTable, $colonne]) {
            Schema::table($nomTable, function (Blueprint $table) use ($colonne): void {
                $table->dropForeign([$colonne]);
                $table->foreign($colonne)->references('id')->on('listes')->restrictOnDelete()->restrictOnUpdate();
            });
        }

        foreach (array_reverse(self::TABLES) as $nomTable) {
            Schema::drop($nomTable);
        }

        Schema::enableForeignKeyConstraints();
    }
};
