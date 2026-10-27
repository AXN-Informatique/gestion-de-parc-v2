<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Procédure documentaire d'un client (legacy `t16_procedure`, 798 lignes) :
        // une fiche de documentation rédigée par AXN, éventuellement publiée au
        // client, à laquelle sont attachés des fichiers.
        //
        // Les fichiers joints (legacy `t16_01_fichiers_joints` + répertoire
        // physique `_procedure_fichier/`) n'ont PAS de table dédiée ici : ils
        // passent par spatie/laravel-medialibrary (collection `fichiers-joints`
        // du modèle Procedure), et leur titre / date de révision sont des
        // `custom_properties` du media, pas des colonnes.
        Schema::create('procedures', function (Blueprint $table): void {
            $table->id();

            // Client propriétaire : legacy `id_client_fk` en NOT NULL DEFAULT '0',
            // et `procedure.php` forçait toujours le client de session à la
            // création — la colonne est donc obligatoire.
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();

            // Legacy `titre_procedure` (NOT NULL DEFAULT ''), seul champ dont le
            // legacy contrôlait la saisie (côté JS uniquement).
            $table->string('titre', 250)->default('');

            // Chiffrement réversible (cast `encrypted`) : le legacy chiffrait déjà
            // ce champ via encrypt()/decrypt(). Le bug du legacy (affichage sans
            // déchiffrement dans `procedure_print_pop.php`) devient impossible par
            // construction — le cast est l'unique point de lecture/écriture.
            $table->text('description')->nullable();

            // Legacy enum('0','1') : publication de la fiche côté extranet client.
            // Sans effet tant que le guard `client` n'existe pas (Phase 9).
            $table->boolean('visible_client')->default(false);

            // Legacy NOT NULL DEFAULT '0000-00-00' (zero-date MySQL) : la colonne
            // est nullable ici, la conversion des zero-dates est faite à l'import.
            $table->date('date_creation')->nullable();

            // Legacy `date_revision`, remise à jour à chaque modification.
            $table->date('date_revision')->nullable();

            // Les colonnes legacy `id_intervenant_fk_createur` /
            // `id_intervenant_fk_modificateur` (vers `t98_intervenant`) ne sont
            // pas reprises : AuthorableTrait les remplace. Comme en Phase 2 pour
            // `clients.intervenant_validateur_id`, le personnel AXN n'étant pas
            // importé dans `users`, elles restent à NULL sur les lignes reprises.
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
        });
    }
};
