<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Familles de la table générique `listes` (legacy `t00_liste`).
 *
 * Le legacy ne contraignait la famille ni par ENUM, ni par CHECK, ni par index :
 * la seule contrainte était le `<select>` alimenté par `SELECT DISTINCT(famille)`
 * (liste.php:86-94), ce qui rendait impossible la création d'une nouvelle famille
 * par l'interface (R00-1). Cet enum fige donc les familles réellement présentes en
 * données et remplace cette contrainte de fait.
 *
 * Décisions associées (references/gestion-de-parc/ANALYSE-PARAMETRES.md § 6) :
 *  - D4  : les valeurs sont normalisées en minuscules (legacy : `Marque`,
 *          `Etat_tache`, `Protocole` en CamelCase, les autres en minuscules ;
 *          le code interrogeait indifféremment `'marque'` ou `'Marque'`, ce qui
 *          ne fonctionnait que grâce à la collation `latin1_swedish_ci`).
 *  - D5  : `type_immobilisation` et `immo_absence` ne sont pas reprises (donnée
 *          morte : table `t18_immobilisations` supprimée, constantes
 *          `TYPE_IMMO_*` de inc/config.php:188-192 utilisées nulle part).
 */
enum FamilleListe: string
{
    case EditeurLogiciel = 'editeur_logiciel';
    case EtatContratMaintenance = 'etat_contrat_maintenance';
    case EtatTache = 'etat_tache';
    case Marque = 'marque';
    case Os = 'os';
    case PeriodeContratMaintenance = 'periode_contrat_maintenance';
    case Protocole = 'protocole';
    case TechnologieImprimante = 'technologie_imprimante';
    case TypeContratMaintenance = 'type_contrat_maintenance';
    case TypeFacturation = 'type_facturation';
    case TypeLicence = 'type_licence';
    case TypeMemoire = 'type_memoire';
    case TypePeripherique = 'type_peripherique';
    case TypePoste = 'type_poste';

    /**
     * Libellé affichable de la famille.
     */
    public function libelle(): string
    {
        return match ($this) {
            self::EditeurLogiciel => 'Éditeur de logiciel',
            self::EtatContratMaintenance => 'État de contrat de maintenance',
            self::EtatTache => 'État de tâche',
            self::Marque => 'Marque',
            self::Os => 'Système d’exploitation',
            self::PeriodeContratMaintenance => 'Périodicité de contrat de maintenance',
            self::Protocole => 'Protocole',
            self::TechnologieImprimante => 'Technologie d’imprimante',
            self::TypeContratMaintenance => 'Type de contrat de maintenance',
            self::TypeFacturation => 'Mode de paiement',
            self::TypeLicence => 'Type de licence',
            self::TypeMemoire => 'Type de mémoire',
            self::TypePeripherique => 'Type de périphérique',
            self::TypePoste => 'Type de poste',
        };
    }

    /**
     * Valeur legacy de la colonne `t00_liste.famille`, avant normalisation (D4).
     */
    public function familleLegacy(): string
    {
        return match ($this) {
            self::EtatTache => 'Etat_tache',
            self::Marque => 'Marque',
            self::Protocole => 'Protocole',
            default => $this->value,
        };
    }

    /**
     * Colonnes qui référencent un item de cette famille.
     *
     * Les tables sont nommées selon les conventions cibles 2.0 ; celles du domaine
     * inventaire n'existent pas encore (phase ultérieure). Le service de
     * remplacement en tient compte : tant qu'une table déclarée est absente du
     * schéma, l'absence de référence n'est pas démontrable et la suppression est
     * refusée (fail-safe, décision D41).
     *
     * @return array<int, array{table: string, colonne: string, legacy: string}>
     */
    public function references(): array
    {
        return match ($this) {
            self::EditeurLogiciel => [
                ['table' => 'logiciels', 'colonne' => 'editeur_id', 'legacy' => 't08_logiciel.id_editeur_fk'],
            ],
            self::Marque => [
                ['table' => 'ecrans', 'colonne' => 'marque_id', 'legacy' => 't09_ecran.id_marque_ecran_fk'],
                ['table' => 'modeles_imprimantes', 'colonne' => 'marque_id', 'legacy' => 't11_imprimante_modele.id_marque_imprimante_fk'],
                ['table' => 'peripheriques', 'colonne' => 'marque_id', 'legacy' => 't13_peripherique.id_marque_peripherique_fk'],
                ['table' => 'modeles_postes', 'colonne' => 'marque_id', 'legacy' => 't14_poste_modele.id_marque_fk'],
            ],
            self::TechnologieImprimante => [
                ['table' => 'modeles_imprimantes', 'colonne' => 'technologie_id', 'legacy' => 't11_imprimante_modele.id_technologie_imprimante_fk'],
            ],
            self::TypePeripherique => [
                ['table' => 'peripheriques', 'colonne' => 'type_id', 'legacy' => 't13_peripherique.id_type_peripherique_fk'],
            ],
            self::TypePoste => [
                ['table' => 'modeles_postes', 'colonne' => 'type_poste_id', 'legacy' => 't14_poste_modele.id_type_poste_fk'],
                ['table' => 'types_postes_avec_ecran', 'colonne' => 'type_poste_id', 'legacy' => 'type_poste_avec_ecran.id_type_poste_fk'],
            ],
            // Domaine inventaire / contrats : tables non encore migrées.
            self::Os => [
                ['table' => 'postes', 'colonne' => 'os_id', 'legacy' => 't03_poste.id_os_fk'],
            ],
            self::TypeMemoire => [
                ['table' => 'postes', 'colonne' => 'type_memoire_id', 'legacy' => 't03_poste.id_type_memoire_fk'],
            ],
            self::Protocole => [
                ['table' => 'postes_protocoles', 'colonne' => 'protocole_id', 'legacy' => 't03_06_poste_protocole.id_protocole_fk'],
            ],
            self::TypeLicence => [
                ['table' => 'clients_logiciels', 'colonne' => 'type_licence_id', 'legacy' => 't01_08_client_logiciel.id_type_licence_fk'],
            ],
            self::EtatContratMaintenance => [
                ['table' => 'contrats_maintenance', 'colonne' => 'etat_id', 'legacy' => 't90_contrat_maintenance.id_etat_fk'],
            ],
            self::TypeContratMaintenance => [
                ['table' => 'contrats_maintenance', 'colonne' => 'type_id', 'legacy' => 't90_contrat_maintenance.id_type_fk'],
            ],
            // Colonnes non contraintes par FK dans le legacy, mais qui stockent bien
            // un `id_liste` (contrat_maintenance.php:336 et :353).
            self::PeriodeContratMaintenance => [
                ['table' => 'contrats_maintenance', 'colonne' => 'periodicite_id', 'legacy' => 't90_contrat_maintenance.periodicite'],
            ],
            self::TypeFacturation => [
                ['table' => 'contrats_maintenance', 'colonne' => 'paiement_id', 'legacy' => 't90_contrat_maintenance.paiement'],
            ],
            self::EtatTache => [
                ['table' => 'demandes_interventions', 'colonne' => 'etat_id', 'legacy' => 't95_demande_intervention.id_etat_fk'],
            ],
        };
    }

    /**
     * Liste des familles pour un `<select>` : valeur => libellé.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->libelle();
        }

        asort($options);

        return $options;
    }
}
