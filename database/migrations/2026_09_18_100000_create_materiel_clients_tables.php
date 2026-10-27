<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Parc propre à chaque client, hors postes : imprimantes installées, éléments
 * réseau et télécom, licences logicielles.
 *
 * Archivage (`deleted_at`) : voir 2026_09_17_100000_create_referentiels_parc_tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imprimantes', function (Blueprint $table): void {
            $table->id();
            // Instance physique chez un client, à ne pas confondre avec le
            // référentiel `modeles_imprimantes`. Seule FK réellement
            // obligatoire : 0 ligne à NULL côté legacy (`t10_imprimante`).
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            // Rattachement géographique facultatif : 815 lignes sur 1474 sans
            // site côté legacy, une imprimante non localisée est un état normal.
            $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();
            // Modèle du référentiel (legacy `id_imprimante_modele_fk`) : porte la
            // marque et la technologie d'impression.
            $table->foreignId('modele_imprimante_id')->nullable()->constrained('modeles_imprimantes')->restrictOnDelete()->restrictOnUpdate();
            $table->string('nom', 100)->nullable();
            $table->string('chemin_reseau', 255)->nullable();
            $table->string('numero_serie', 100)->nullable();
            // Chiffrement réversible (cast `encrypted`) : le legacy chiffrait déjà
            // ces commentaires AXN, le support doit pouvoir les relire.
            $table->text('commentaires')->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            // Une imprimante archivée reste cochée sur la fiche des postes qui la
            // référencent (`postes_imprimantes`, RT-4d) ; elle n'est simplement
            // plus proposée à l'ajout.
            $table->softDeletes();
        });

        Schema::create('elements_reseau', function (Blueprint $table): void {
            $table->id();
            // Élément réseau propre à un client (legacy `t15_element_reseau`) :
            // 0 ligne sans client côté legacy.
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('libelle', 100)->nullable();
            // Chiffrement réversible (cast `encrypted`) : le legacy chiffrait déjà
            // les caractéristiques, le support AXN doit pouvoir les relire.
            $table->text('caracteristiques')->nullable();
            // Le legacy reconstituait l'adresse à partir de quatre octets saisis
            // séparément : un simple champ texte au format IPv4 le remplace ici.
            $table->string('adresse_ip', 15)->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
        });

        Schema::create('elements_telecom', function (Blueprint $table): void {
            $table->id();
            // Élément télécom propre à un client (table legacy déjà nommée
            // `elements_telecom`) : 0 ligne sans client côté legacy.
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            // Legacy `varchar(255)`, volontairement pas harmonisé sur les 100
            // caractères de `elements_reseau.libelle`.
            $table->string('libelle', 255)->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
        });

        // Licence logicielle détenue par un client (legacy
        // `t01_08_client_logiciel`) : ce n'est pas une table de liaison pure,
        // elle porte ses propres données (n° de série, date d'achat, type de
        // licence, nombre de postes autorisés, commentaires AXN).
        //
        // Le nom de table et les colonnes `logiciel_id`/`type_licence_id` sont
        // contractuels : ils sont déclarés comme références du référentiel
        // (RemplacementReferentielService::REFERENCES et FamilleListe::references()).
        Schema::create('clients_logiciels', function (Blueprint $table): void {
            $table->id();
            // Client propriétaire de la licence : 0 ligne à NULL côté legacy, et
            // `clt_logiciel.php` forçait toujours le client de session à la
            // création — la colonne est donc obligatoire.
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            // Logiciel du référentiel : 0 ligne à NULL côté legacy. La
            // suppression est barrée (RESTRICT) au profit du workflow
            // « remplacer puis supprimer » du référentiel (RT-5).
            $table->foreignId('logiciel_id')->constrained('logiciels')->restrictOnDelete()->restrictOnUpdate();
            // Legacy `num_serie`.
            $table->string('numero_serie', 100)->nullable();
            $table->date('date_achat')->nullable();
            // Type de licence — item de la famille `type_licence` (legacy
            // `id_type_licence_fk`) : 447 lignes sur 3160 sans type, la colonne
            // reste donc nullable.
            $table->foreignId('type_licence_id')->nullable()->constrained('listes')->restrictOnDelete()->restrictOnUpdate();
            // Nombre de postes que la licence autorise (legacy `nb_licence_poste`) :
            // information déclarative, aucun contrôle ne s'appuie dessus côté legacy.
            $table->integer('nombre_licences')->nullable();
            // Chiffrement réversible (cast `encrypted`) : le legacy chiffrait déjà
            // ce champ (« Commentaires AXN », invisible pour un profil client),
            // le support doit pouvoir le relire.
            $table->text('commentaires')->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            // Une licence archivée reste installée sur les postes qui la portent
            // (`postes_clients_logiciels`) et affichée sur leur fiche comme sur les
            // comptes-rendus qui la désignent (`interventions.client_logiciel_id`,
            // RT-4d) ; elle n'est simplement plus proposée à l'installation.
            $table->softDeletes();
        });
    }
};
