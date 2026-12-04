<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contrats de maintenance, sites couverts et historique mensuel des soldes.
 *
 * Créées avant `interventions`, qui référence `contrats_maintenance`.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Contrat de maintenance d'un client (legacy `t90_contrat_maintenance`). Il vend un forfait horaire
        // mensuel consommé par les interventions ; le solde mensuel est historisé dans
        // `historiques_solde_contrat_maintenance`.
        //
        // Aucun solde calculé ici : voir App\Services\ContratsMaintenance\CalculSyntheseContratMaintenance.
        // Pas de colonne `actif` (le legacy n'en avait pas) : la fin de vie passe par `etat_id`
        // (famille `etat_contrat_maintenance`) et `date_fin`.
        Schema::create('contrats_maintenance', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();

            // Legacy `num_cm`. Aucune contrainte d'unicité : le legacy ne
            // vérifiait jamais les doublons avant insertion, et les données
            // reprises en contiennent.
            $table->string('numero_contrat', 20);

            $table->string('intitule', 100)->nullable();

            // Legacy `date_debut` / `duree` (mois) / `date_fin`. La date de fin est stockée, pas dérivée :
            // calculée en JavaScript à la saisie, elle peut diverger de `date_debut + duree_mois`.
            $table->date('date_debut');
            $table->integer('duree_mois');
            $table->date('date_fin');

            // Références au référentiel `listes` (familles `type_contrat_maintenance` et
            // `etat_contrat_maintenance`), RESTRICT comme tous les référentiels depuis la Phase 1.
            $table->foreignId('type_id')->constrained('listes')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('etat_id')->constrained('listes')->restrictOnDelete()->restrictOnUpdate();

            // Legacy `commentaire_contrat` (visible du client) et
            // `commentaire_axn` (note interne).
            $table->string('commentaire_contractuel', 100)->nullable();
            $table->string('commentaire_interne', 100)->nullable();

            // Legacy `mail` : destinataire du suivi mensuel.
            $table->string('email_envoi_compte_rendu', 100)->nullable();

            // Legacy `quantite` (TIME) : quota horaire vendu par mois, converti
            // en minutes à l'import comme toutes les durées depuis la Phase 7.
            $table->integer('duree_forfait_minutes')->default(0);

            // Legacy `unite` : nom trompeur, c'est bien un montant (label HTML
            // « Prix unitaire » + suffixe « € HT » dans `contrat_maintenance.php`),
            // sans aucune FK vers un référentiel d'unités.
            $table->decimal('prix_unitaire_ht', 10, 2)->nullable();

            // Legacy `prix` / `prix_hors_forfait`, stockés côté legacy dans des
            // colonnes texte avec des virgules décimales françaises : convertis
            // en decimal à l'import.
            $table->decimal('prix_forfait', 10, 2)->nullable();
            $table->decimal('prix_heure_hors_forfait', 10, 2)->nullable();

            // Legacy `periodicite` : famille `periode_contrat_maintenance`.
            $table->foreignId('periodicite_id')->nullable()->constrained('listes')->restrictOnDelete()->restrictOnUpdate();

            // Legacy `paiement` : malgré son nom, la famille référencée est `type_facturation`
            // (`contrat_maintenance.php`). Le nom `paiement_id` est réservé par FamilleListe::references().
            $table->foreignId('paiement_id')->nullable()->constrained('listes')->restrictOnDelete()->restrictOnUpdate();

            // Legacy `excedent_autorise` (TIME) : dépassement toléré avant
            // alerte, suggéré par le legacy à 2× le quota mensuel.
            $table->integer('depassement_autorise_minutes')->default(0);

            // Legacy `plafonner` / `plafond` (TIME) : plafonnement du report de
            // solde d'un mois sur l'autre. Coché par défaut à la création côté
            // legacy.
            $table->boolean('est_plafonne')->default(false);
            $table->integer('plafond_minutes')->default(0);

            // Legacy `solde_initial` (TIME) : solde d'ouverture du contrat, point
            // de départ du calcul de synthèse.
            $table->integer('solde_initial_minutes')->default(0);

            // Legacy `mode_envoi` (int) : enum PHP App\Enums\ModeEnvoiCompteRendu
            // (1 = lien mail, 2 = pièce jointe). Le `<select>` correspondant est
            // désactivé côté legacy, mais les deux valeurs restent figées.
            $table->unsignedTinyInteger('mode_envoi')->nullable();

            // Legacy `telemaintenance` : droit annuel de télémaintenance, mention
            // portée sur le PDF de suivi.
            $table->boolean('acces_telemaintenance')->default(false);

            // Legacy `excedent_facturable`, coché par défaut à la création.
            $table->boolean('depassement_facturable')->default(true);

            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
        });

        // Sites couverts par un contrat, avec la durée de déplacement forfaitaire propre à chaque site
        // (legacy `t90_17_site_cm`). Pivot avec donnée propre, d'où le nom de table alphabétique.
        //
        // `frais` (TIME) devient `duree_deplacement_minutes` : c'est une durée, composée de deux champs
        // heures/minutes dans `contrat_maintenance.php`.
        Schema::create('contrat_maintenance_site', function (Blueprint $table): void {
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
            $table->foreignId('contrat_maintenance_id')->constrained('contrats_maintenance')->cascadeOnDelete();

            $table->integer('duree_deplacement_minutes')->default(0);

            $table->primary(['site_id', 'contrat_maintenance_id']);
        });

        // Historique mensuel du solde d'un contrat (legacy `t91_historique_solde_cm`).
        //
        // Stockage pur, écrit par App\Services\ContratsMaintenance\CalculSyntheseContratMaintenance.
        // Règle legacy reprise : une fois la ligne d'un mois écrite, ses valeurs font foi (persistance
        // plutôt que calcul à la volée).
        Schema::create('historiques_solde_contrat_maintenance', function (Blueprint $table): void {
            $table->id();

            // Nom de contrainte explicite : le nom auto-généré par Laravel dépasse
            // la limite de 64 caractères d'un identifiant MySQL sur ce nom de table.
            $table->foreignId('contrat_maintenance_id')
                ->constrained('contrats_maintenance', indexName: 'historiques_solde_cm_contrat_id_foreign')
                ->cascadeOnDelete();

            // Legacy `solde_debut` / `excedent_facture` / `a_reporter` (TIME) :
            // convertis en minutes à l'import, comme toutes les durées depuis la
            // Phase 7. Le solde peut être négatif (dépassement de forfait).
            $table->integer('solde_debut_minutes')->default(0);
            $table->integer('excedent_facture_minutes')->default(0);

            // Legacy `valide_excedent` : validation manuelle du dépassement, qui
            // conditionne son affichage sur le PDF de suivi et sa prise en compte
            // dans le solde courant.
            $table->boolean('depassement_valide')->default(false);
            $table->string('commentaire_depassement', 255)->nullable();

            // Legacy `plafonnement` : indépendant de `est_plafonne` du contrat, dupliqué mois par mois et figé
            // sur la ligne même si le contrat est modifié ensuite.
            $table->boolean('est_plafonne')->default(false);

            $table->integer('a_reporter_minutes')->default(0);

            // Legacy `annee_mois`, varchar(6) au format "202609" : devient une
            // vraie date positionnée au premier jour du mois, plus idiomatique et
            // ordonnable sans parsing de chaîne.
            $table->date('mois');

            $table->timestamps();

            $table->unique(['contrat_maintenance_id', 'mois'], 'historiques_solde_cm_contrat_mois_unique');
        });
    }
};
