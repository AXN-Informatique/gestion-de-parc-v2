<?php

declare(strict_types=1);

namespace App\Enums;

use App\Models\EditeurLogiciel;
use App\Models\EtatContratMaintenance;
use App\Models\EtatTache;
use App\Models\Marque;
use App\Models\ModePaiement;
use App\Models\ParametreSimple;
use App\Models\PeriodiciteContratMaintenance;
use App\Models\Protocole;
use App\Models\SystemeExploitation;
use App\Models\TechnologieImprimante;
use App\Models\TypeContratMaintenance;
use App\Models\TypeLicence;
use App\Models\TypeMemoire;
use App\Models\TypePeripherique;
use App\Models\TypePoste;

/**
 * Paramètres simples du référentiel « gestion de parc » : un libellé et un ordre,
 * qui alimentent les listes déroulantes des fiches.
 *
 * Chaque cas correspond à une table dédiée, issue de l'éclatement de la table
 * générique legacy `t00_liste` (une famille legacy = une table). La valeur du cas
 * est le segment d'URL de son écran d'administration ; l'ordre des cas est celui
 * du menu « Paramètres ».
 *
 * Reprise des décisions du référentiel (references/gestion-de-parc/ANALYSE-PARAMETRES.md § 6) :
 *  - D4 : le legacy mélangeait la casse des familles (`Marque`, `Etat_tache`,
 *    `Protocole`) ; `familleLegacy()` conserve la valeur d'origine pour l'import ;
 *  - D5 : `type_immobilisation` et `immo_absence` ne sont pas reprises (donnée
 *    morte : table `t18_immobilisations` supprimée, constantes `TYPE_IMMO_*`
 *    utilisées nulle part).
 */
enum TypeParametreSimple: string
{
    // Matériel
    case Marque = 'marques';
    case TypePoste = 'types-postes';
    case TypeMemoire = 'types-memoires';
    case SystemeExploitation = 'systemes-exploitation';
    case TechnologieImprimante = 'technologies-imprimantes';
    case TypePeripherique = 'types-peripheriques';
    case Protocole = 'protocoles';

    // Logiciels
    case EditeurLogiciel = 'editeurs-logiciels';
    case TypeLicence = 'types-licences';

    // Contrats
    case TypeContratMaintenance = 'types-contrats-maintenance';
    case EtatContratMaintenance = 'etats-contrats-maintenance';
    case PeriodiciteContratMaintenance = 'periodicites-contrats-maintenance';
    case ModePaiement = 'modes-paiement';

    // Interventions
    case EtatTache = 'etats-taches';

    /**
     * Désignation du paramètre (libellé de la famille legacy).
     */
    public function libelle(): string
    {
        return match ($this) {
            self::Marque => 'Marque',
            self::TypePoste => 'Type de poste',
            self::TypeMemoire => 'Type de mémoire',
            self::SystemeExploitation => 'Système d’exploitation',
            self::TechnologieImprimante => 'Technologie d’imprimante',
            self::TypePeripherique => 'Type de périphérique',
            self::Protocole => 'Protocole',
            self::EditeurLogiciel => 'Éditeur de logiciel',
            self::TypeLicence => 'Type de licence',
            self::TypeContratMaintenance => 'Type de contrat de maintenance',
            self::EtatContratMaintenance => 'État de contrat de maintenance',
            self::PeriodiciteContratMaintenance => 'Périodicité de contrat de maintenance',
            self::ModePaiement => 'Mode de paiement',
            self::EtatTache => 'État de tâche',
        };
    }

    /**
     * Titre de l'écran et du menu, au pluriel comme les autres rubriques du
     * référentiel (Processeurs, Logiciels, Modèles de postes).
     */
    public function libellePluriel(): string
    {
        return match ($this) {
            self::Marque => 'Marques',
            self::TypePoste => 'Types de postes',
            self::TypeMemoire => 'Types de mémoire',
            self::SystemeExploitation => 'Systèmes d’exploitation',
            self::TechnologieImprimante => 'Technologies d’imprimantes',
            self::TypePeripherique => 'Types de périphériques',
            self::Protocole => 'Protocoles',
            self::EditeurLogiciel => 'Éditeurs de logiciels',
            self::TypeLicence => 'Types de licences',
            self::TypeContratMaintenance => 'Types de contrats de maintenance',
            self::EtatContratMaintenance => 'États de contrats de maintenance',
            self::PeriodiciteContratMaintenance => 'Périodicités de contrats de maintenance',
            self::ModePaiement => 'Modes de paiement',
            self::EtatTache => 'États de tâches',
        };
    }

    /**
     * Rubrique du menu « Paramètres ».
     */
    public function rubrique(): string
    {
        return match ($this) {
            self::Marque,
            self::TypePoste,
            self::TypeMemoire,
            self::SystemeExploitation,
            self::TechnologieImprimante,
            self::TypePeripherique,
            self::Protocole => 'Matériel',
            self::EditeurLogiciel,
            self::TypeLicence => 'Logiciels',
            self::TypeContratMaintenance,
            self::EtatContratMaintenance,
            self::PeriodiciteContratMaintenance,
            self::ModePaiement => 'Contrats',
            self::EtatTache => 'Interventions',
        };
    }

    /**
     * Modèle Eloquent du paramètre.
     *
     * @return class-string<ParametreSimple>
     */
    public function modele(): string
    {
        return match ($this) {
            self::Marque => Marque::class,
            self::TypePoste => TypePoste::class,
            self::TypeMemoire => TypeMemoire::class,
            self::SystemeExploitation => SystemeExploitation::class,
            self::TechnologieImprimante => TechnologieImprimante::class,
            self::TypePeripherique => TypePeripherique::class,
            self::Protocole => Protocole::class,
            self::EditeurLogiciel => EditeurLogiciel::class,
            self::TypeLicence => TypeLicence::class,
            self::TypeContratMaintenance => TypeContratMaintenance::class,
            self::EtatContratMaintenance => EtatContratMaintenance::class,
            self::PeriodiciteContratMaintenance => PeriodiciteContratMaintenance::class,
            self::ModePaiement => ModePaiement::class,
            self::EtatTache => EtatTache::class,
        };
    }

    /**
     * Table du paramètre.
     */
    public function table(): string
    {
        return str_replace('-', '_', $this->value);
    }

    /**
     * Valeur de la colonne legacy `t00_liste.famille` dont le paramètre est issu.
     */
    public function familleLegacy(): string
    {
        return match ($this) {
            self::Marque => 'Marque',
            self::TypePoste => 'type_poste',
            self::TypeMemoire => 'type_memoire',
            self::SystemeExploitation => 'os',
            self::TechnologieImprimante => 'technologie_imprimante',
            self::TypePeripherique => 'type_peripherique',
            self::Protocole => 'Protocole',
            self::EditeurLogiciel => 'editeur_logiciel',
            self::TypeLicence => 'type_licence',
            self::TypeContratMaintenance => 'type_contrat_maintenance',
            self::EtatContratMaintenance => 'etat_contrat_maintenance',
            self::PeriodiciteContratMaintenance => 'periode_contrat_maintenance',
            self::ModePaiement => 'type_facturation',
            self::EtatTache => 'Etat_tache',
        };
    }

    /**
     * Colonnes qui référencent un élément de ce paramètre.
     *
     * Le service de remplacement en tient compte : tant qu'une table déclarée est
     * absente du schéma, l'absence de référence n'est pas démontrable et la
     * suppression est refusée (fail-safe, décision D41).
     *
     * @return array<int, array{table: string, colonne: string, legacy: string}>
     */
    public function references(): array
    {
        return match ($this) {
            self::Marque => [
                ['table' => 'ecrans', 'colonne' => 'marque_id', 'legacy' => 't09_ecran.id_marque_ecran_fk'],
                ['table' => 'modeles_imprimantes', 'colonne' => 'marque_id', 'legacy' => 't11_imprimante_modele.id_marque_imprimante_fk'],
                ['table' => 'peripheriques', 'colonne' => 'marque_id', 'legacy' => 't13_peripherique.id_marque_peripherique_fk'],
                ['table' => 'modeles_postes', 'colonne' => 'marque_id', 'legacy' => 't14_poste_modele.id_marque_fk'],
            ],
            self::TypePoste => [
                ['table' => 'modeles_postes', 'colonne' => 'type_poste_id', 'legacy' => 't14_poste_modele.id_type_poste_fk'],
                ['table' => 'types_postes_avec_ecran', 'colonne' => 'type_poste_id', 'legacy' => 'type_poste_avec_ecran.id_type_poste_fk'],
            ],
            self::TypeMemoire => [
                ['table' => 'postes', 'colonne' => 'type_memoire_id', 'legacy' => 't03_poste.id_type_memoire_fk'],
            ],
            self::SystemeExploitation => [
                ['table' => 'postes', 'colonne' => 'os_id', 'legacy' => 't03_poste.id_os_fk'],
            ],
            self::TechnologieImprimante => [
                ['table' => 'modeles_imprimantes', 'colonne' => 'technologie_id', 'legacy' => 't11_imprimante_modele.id_technologie_imprimante_fk'],
            ],
            self::TypePeripherique => [
                ['table' => 'peripheriques', 'colonne' => 'type_id', 'legacy' => 't13_peripherique.id_type_peripherique_fk'],
            ],
            self::Protocole => [
                ['table' => 'postes_protocoles', 'colonne' => 'protocole_id', 'legacy' => 't03_06_poste_protocole.id_protocole_fk'],
            ],
            self::EditeurLogiciel => [
                ['table' => 'logiciels', 'colonne' => 'editeur_id', 'legacy' => 't08_logiciel.id_editeur_fk'],
            ],
            self::TypeLicence => [
                ['table' => 'clients_logiciels', 'colonne' => 'type_licence_id', 'legacy' => 't01_08_client_logiciel.id_type_licence_fk'],
            ],
            self::TypeContratMaintenance => [
                ['table' => 'contrats_maintenance', 'colonne' => 'type_id', 'legacy' => 't90_contrat_maintenance.id_type_fk'],
            ],
            self::EtatContratMaintenance => [
                ['table' => 'contrats_maintenance', 'colonne' => 'etat_id', 'legacy' => 't90_contrat_maintenance.id_etat_fk'],
            ],
            // Colonnes non contraintes par FK dans le legacy, mais qui stockent bien
            // un `id_liste` (contrat_maintenance.php:336 et :353).
            self::PeriodiciteContratMaintenance => [
                ['table' => 'contrats_maintenance', 'colonne' => 'periodicite_id', 'legacy' => 't90_contrat_maintenance.periodicite'],
            ],
            self::ModePaiement => [
                ['table' => 'contrats_maintenance', 'colonne' => 'paiement_id', 'legacy' => 't90_contrat_maintenance.paiement'],
            ],
            self::EtatTache => [
                ['table' => 'demandes_interventions', 'colonne' => 'etat_id', 'legacy' => 't95_demande_intervention.id_etat_fk'],
            ],
        };
    }

    /**
     * Paramètres regroupés par rubrique, dans l'ordre du menu.
     *
     * @return array<string, array<int, self>>
     */
    public static function parRubrique(): array
    {
        $rubriques = [];

        foreach (self::cases() as $type) {
            $rubriques[$type->rubrique()][] = $type;
        }

        return $rubriques;
    }
}
