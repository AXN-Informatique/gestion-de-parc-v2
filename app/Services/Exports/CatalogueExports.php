<?php

declare(strict_types=1);

namespace App\Services\Exports;

use App\Exports\HeuresInterventionsExport;
use App\Exports\JournalConnexionsExport;
use App\Exports\MensuelContratsMaintenanceExport;
use App\Exports\PostesTransversalExport;
use App\Exports\SituationContratsMaintenanceExport;
use App\Exports\TempsInterventionsExport;
use App\Http\Listings\Clients\JournalConnexionsListing;
use App\Models\Client;
use Carbon\CarbonImmutable;

/**
 * Catalogue des exports Excel proposés par l'écran « Exports ».
 *
 * Les colonnes affichées viennent de `headings()` de chaque classe d'export : le fichier et sa description ne peuvent pas
 * diverger. Les durées ne sont données que lorsqu'elles ont été mesurées (≈ 30 s pour les temps d'intervention, ≈ 5 s pour
 * le parc de postes) ; les autres exports sont simplement « Rapide ».
 *
 * `type` pilote le comportement de la ligne : `direct` (aucun critère), `mois` (critère `mois` dans la ligne) ou `client`
 * (panneau latéral : client, contrat, périodes).
 *
 * @phpstan-type Entree array{
 *     cle: string,
 *     groupe: string,
 *     titre: string,
 *     sous_titre: string,
 *     ancien_nom: string,
 *     icone: string,
 *     perimetre: string,
 *     poids: 'leger'|'moyen'|'lourd',
 *     poids_detail: string|null,
 *     avertissement: string|null,
 *     description: string,
 *     parametres: array<int, array{0: string, 1: string}>,
 *     faits: string,
 *     colonnes: array<int, string>,
 *     type: 'direct'|'mois'|'client',
 *     url: string|null,
 *     recap: string,
 *     fichier: string,
 * }
 */
class CatalogueExports
{
    public const string GROUPE_FIN_DE_MOIS = 'Fin de mois';

    public const string GROUPE_A_LA_DEMANDE = 'À la demande';

    /**
     * @return array<int, Entree>
     */
    public function entrees(): array
    {
        $aujourdhui = CarbonImmutable::today();

        return [
            [
                'cle' => 'cm-liste',
                'groupe' => self::GROUPE_FIN_DE_MOIS,
                'titre' => 'Liste des contrats de maintenance',
                'sous_titre' => 'Mensuel, ligne TOTAUX en fin de fichier',
                'ancien_nom' => 'Export liste CM',
                'icone' => 'fa-file-contract',
                'perimetre' => 'Contrats en cours au mois choisi',
                'poids' => 'leger',
                'poids_detail' => null,
                'avertissement' => null,
                'description' => 'Tous les contrats de maintenance en cours au mois choisi, avec l’échéance de facturation, le solde à reporter, les alertes de dépassement d’excédent et de renouvellement, et la valorisation du surplus horaire. Les soldes sont lus tels qu’ils ont déjà été calculés : l’export ne recalcule rien. Un contrat dont le mois n’a pas été calculé reste dans le fichier, avec la mention « Non calculé ».',
                'parametres' => [['Mois (obligatoire)', 'Dans la ligne. Par défaut : le mois dernier.']],
                'faits' => 'Une ligne par contrat · ligne TOTAUX en bas',
                'colonnes' => (new MensuelContratsMaintenanceExport($aujourdhui))->headings(),
                'type' => 'mois',
                'url' => route('admin.clients.export-mensuel-contrats-maintenance.generer'),
                'recap' => 'les contrats de maintenance en cours en {mois}, tous clients, avec une ligne TOTAUX',
                'fichier' => 'contrats-maintenance-{mois}.xlsx',
            ],
            [
                'cle' => 'cm-situation',
                'groupe' => self::GROUPE_FIN_DE_MOIS,
                'titre' => 'Situation des contrats de maintenance',
                'sous_titre' => 'À la date du jour ('.$aujourdhui->format('d/m/Y').'), « hors CM » exclu',
                'ancien_nom' => '',
                'icone' => 'fa-list-check',
                'perimetre' => 'Contrats en cours',
                'poids' => 'leger',
                'poids_detail' => null,
                'avertissement' => null,
                'description' => 'L’état de chaque contrat de maintenance au jour de l’export : dates, quota, montant mensuel, solde actuel et statut. Les contrats « hors CM » sont exclus.',
                'parametres' => [['Aucun', 'La situation est calculée à la date du téléchargement.']],
                'faits' => 'Une ligne par contrat · « hors CM » exclu',
                'colonnes' => (new SituationContratsMaintenanceExport($aujourdhui))->headings(),
                'type' => 'direct',
                'url' => route('admin.clients.export-situation-contrats-maintenance'),
                'recap' => 'la situation au '.$aujourdhui->format('d/m/Y').' de tous les contrats de maintenance, hors « hors CM »',
                'fichier' => 'situation-contrats-maintenance.xlsx',
            ],
            [
                'cle' => 'heures',
                'groupe' => self::GROUPE_A_LA_DEMANDE,
                'titre' => 'Temps d’intervention',
                'sous_titre' => 'Tout l’historique, une ligne par intervenant et par compte-rendu',
                'ancien_nom' => 'Export des heures',
                'icone' => 'fa-clock',
                'perimetre' => 'Tous clients',
                'poids' => 'lourd',
                'poids_detail' => '> 60 000 lignes · ≈ 30 s',
                'avertissement' => 'Plus de 60 000 lignes : comptez environ 30 s. Gardez l’onglet ouvert, le téléchargement démarrera seul.',
                'description' => 'Tout l’historique des temps saisis, tous clients : une ligne par intervenant et par compte-rendu, et une ligne « Trajet » par compte-rendu pour qu’une somme dans le tableur ne compte pas le trajet plusieurs fois.',
                'parametres' => [['Aucun', 'Tout l’historique. Pour un seul client ou une période, utilisez « Heures d’un client ».']],
                'faits' => 'Une ligne par intervenant et par compte-rendu · plus de 60 000 lignes',
                'colonnes' => (new TempsInterventionsExport)->headings(),
                'type' => 'direct',
                'url' => route('admin.clients.export-temps-interventions'),
                'recap' => 'tout l’historique des temps d’intervention, tous clients, une ligne par intervenant et par compte-rendu',
                'fichier' => 'temps-interventions.xlsx',
            ],
            [
                'cle' => 'heures-client',
                'groupe' => self::GROUPE_A_LA_DEMANDE,
                'titre' => 'Heures d’un client',
                'sous_titre' => 'Comptes-rendus d’un client, par contrat et par période',
                'ancien_nom' => 'Export heures client',
                'icone' => 'fa-user-clock',
                'perimetre' => 'Un client',
                'poids' => 'leger',
                'poids_detail' => null,
                'avertissement' => null,
                'description' => 'Les comptes-rendus d’intervention d’un client, une ligne par compte-rendu, temps agrégés sur tous les intervenants. Filtrez par contrat de maintenance (ou « hors contrat ») et par période.',
                'parametres' => [
                    ['Client (obligatoire)', 'Dans les champs ci-dessous.'],
                    ['Contrat, périodes', 'Facultatifs : un contrat ou « hors contrat » ; demande du/au ; intervention du/au.'],
                ],
                'faits' => 'Une ligne par compte-rendu',
                'colonnes' => (new HeuresInterventionsExport(new Client, []))->headings(),
                'type' => 'client',
                'url' => null,
                'recap' => '',
                'fichier' => 'heures-interventions-{client}.xlsx',
            ],
            [
                'cle' => 'postes',
                'groupe' => self::GROUPE_A_LA_DEMANDE,
                'titre' => 'Parc de postes',
                'sous_titre' => 'Ancienneté, compatibilité Windows 11, contrats en cours, archivés compris',
                'ancien_nom' => 'Export des postes',
                'icone' => 'fa-computer',
                'perimetre' => 'Tous clients',
                'poids' => 'moyen',
                'poids_detail' => '≈ 5 s',
                'avertissement' => 'Comptez environ 5 s : le téléchargement démarrera seul.',
                'description' => 'Le parc de tous les clients, postes archivés compris : ancienneté, compatibilité Windows 11 du processeur et contrats en cours.',
                'parametres' => [['Aucun', 'Tous les postes de tous les clients, actifs et archivés.']],
                'faits' => 'Une ligne par poste · archivés compris',
                'colonnes' => (new PostesTransversalExport)->headings(),
                'type' => 'direct',
                'url' => route('admin.clients.export-postes-transversal'),
                'recap' => 'le parc de postes de tous les clients, postes archivés compris, avec ancienneté, compatibilité Windows 11 et contrats en cours',
                'fichier' => 'postes-tous-clients.xlsx',
            ],
            [
                'cle' => 'connexions',
                'groupe' => self::GROUPE_A_LA_DEMANDE,
                'titre' => 'Journal de connexions à l’extranet',
                'sous_titre' => 'Connexions des utilisateurs clients',
                'ancien_nom' => 'Suivi clients',
                'icone' => 'fa-right-to-bracket',
                'perimetre' => 'Tous clients',
                'poids' => 'leger',
                'poids_detail' => null,
                'avertissement' => null,
                'description' => 'L’historique des connexions des clients à leur extranet : date et heure, identifiant utilisé, adresse IP, navigateur, plateforme et déconnexion.',
                'parametres' => [['Aucun', 'Tout l’historique des connexions, tous clients.']],
                'faits' => 'Une ligne par connexion',
                'colonnes' => (new JournalConnexionsExport(app(JournalConnexionsListing::class)))->headings(),
                'type' => 'direct',
                'url' => route('admin.clients.journal-connexions.export'),
                'recap' => 'tout le journal de connexions à l’extranet, tous clients',
                'fichier' => 'journal-connexions.xlsx',
            ],
        ];
    }
}
