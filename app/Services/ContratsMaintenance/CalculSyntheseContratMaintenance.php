<?php

declare(strict_types=1);

namespace App\Services\ContratsMaintenance;

use App\Models\ContratMaintenance;
use App\Models\HistoriqueSoldeContratMaintenance;
use App\Models\Intervention;
use Carbon\CarbonImmutable;

/**
 * Moteur unique de calcul du solde d'un contrat de maintenance — port fidèle de
 * `inc/fonctions_calcul_synthese.php` (`calcul_synthese_contrat()` /
 * `calcul_synthese_intermediaire_mois()`) du legacy gestion-de-parc.
 *
 * Le legacy avait deux moteurs divergents : celui-ci (centralisé, persistant,
 * utilisé par `contrat_maintenance_pdf.php`/`suivi_cm_csv.php`) et un second ad
 * hoc, non persisté, basé sur `NOW()` (`suivi_cm_a_la_date_du_jour.php`). Seul
 * celui-ci est repris — c'est la décision actée pour cette phase.
 *
 * Règles reprises à l'identique :
 *  - aucun mois antérieur à 2007-08 n'est comptabilisé (date de mise en service
 *    du module CM côté legacy, codée en dur dans les deux moteurs d'origine) ;
 *  - une ligne d'historique déjà écrite pour un mois fait foi pour les champs
 *    saisis manuellement (`excedent_facture_minutes`, `depassement_valide`,
 *    `commentaire_depassement`, `est_plafonne`) — elle n'est PAS recalculée à
 *    l'identique de la valeur par défaut du contrat, seuls solde/consommation/
 *    à-reporter sont toujours recalculés à partir des données actuelles ;
 *  - le report du mois M devient le solde de départ du mois M+1.
 *
 * Écart volontaire par rapport au legacy : ce calcul n'est jamais déclenché par
 * une simple consultation (le legacy réécrivait tout l'historique à chaque
 * génération de PDF/export) — seul un appel explicite (bouton « Recalculer »)
 * l'exécute, cf. `ContratMaintenanceSyntheseController::recalculer()`.
 */
final class CalculSyntheseContratMaintenance
{
    /**
     * Mois de mise en service du module CM (aaaammm), en dur côté legacy dans
     * les deux moteurs d'origine — aucun mois antérieur n'est comptabilisé.
     */
    private const int MOIS_MISE_EN_SERVICE = 200708;

    /**
     * Calcule (et persiste) le solde mois par mois d'un contrat, sur toute sa
     * durée (`duree_mois` mois à compter de `date_debut`, mois de début inclus).
     *
     * @return array<int, array{mois: CarbonImmutable, solde_debut_minutes: int, consommation_minutes: int, solde_actuel_minutes: int, excedent_facture_minutes: int, depassement_valide: bool, commentaire_depassement: ?string, est_plafonne: bool, a_reporter_minutes: int}>
     *                                                                                                                                                                                                                                                                          indexé par année-mois (aaaammm)
     */
    public function calculer(ContratMaintenance $contrat): array
    {
        $report = $contrat->solde_initial_minutes;
        $resultats = [];
        $curseur = CarbonImmutable::parse($contrat->date_debut)->startOfMonth();

        for ($i = 0; $i < $contrat->duree_mois; $i++) {
            $anneeMois = (int) $curseur->format('Ym');

            if ($anneeMois >= self::MOIS_MISE_EN_SERVICE) {
                $resultat = $this->calculerMois($contrat, $report, $curseur);
                $resultats[$anneeMois] = $resultat;
                $report = $resultat['a_reporter_minutes'];
            }

            $curseur = $curseur->addMonth();
        }

        return $resultats;
    }

    /**
     * @return array{mois: CarbonImmutable, solde_debut_minutes: int, consommation_minutes: int, solde_actuel_minutes: int, excedent_facture_minutes: int, depassement_valide: bool, commentaire_depassement: ?string, est_plafonne: bool, a_reporter_minutes: int}
     */
    private function calculerMois(ContratMaintenance $contrat, int $report, CarbonImmutable $mois): array
    {
        $existant = HistoriqueSoldeContratMaintenance::query()
            ->where('contrat_maintenance_id', $contrat->id)
            ->whereDate('mois', $mois->toDateString())
            ->first();

        // Les champs saisis manuellement font foi s'ils existent déjà en base ;
        // sinon valeurs par défaut, dont le plafonnement hérité du contrat.
        $excedentFactureMinutes = $existant->excedent_facture_minutes ?? 0;
        $depassementValide = $existant->depassement_valide ?? false;
        $commentaireDepassement = $existant->commentaire_depassement ?? null;
        $estPlafonne = $existant?->est_plafonne ?? $contrat->est_plafonne;

        $consommationMinutes = Intervention::query()
            ->where('contrat_maintenance_id', $contrat->id)
            ->whereBetween('date_realisation', [$mois->startOfMonth()->toDateString(), $mois->endOfMonth()->toDateString()])
            ->get()
            ->sum(fn (Intervention $intervention): int => $intervention->dureeTotaleMinutes());

        $soldeDebut = $report + $contrat->duree_forfait_minutes;
        $soldeActuel = $soldeDebut - $consommationMinutes;
        $excedentAReporter = $depassementValide ? $excedentFactureMinutes : 0;

        $aReporter = $estPlafonne
            ? min($soldeActuel + $excedentAReporter, $contrat->plafond_minutes - $contrat->duree_forfait_minutes)
            : $soldeActuel + $excedentAReporter;

        HistoriqueSoldeContratMaintenance::updateOrCreate(
            [
                'contrat_maintenance_id' => $contrat->id,
                'mois' => $mois->toDateString(),
            ],
            [
                'solde_debut_minutes' => $soldeDebut,
                'excedent_facture_minutes' => $excedentFactureMinutes,
                'depassement_valide' => $depassementValide,
                'commentaire_depassement' => $commentaireDepassement,
                'est_plafonne' => $estPlafonne,
                'a_reporter_minutes' => $aReporter,
            ],
        );

        return [
            'mois' => $mois,
            'solde_debut_minutes' => $soldeDebut,
            'consommation_minutes' => $consommationMinutes,
            'solde_actuel_minutes' => $soldeActuel,
            'excedent_facture_minutes' => $excedentFactureMinutes,
            'depassement_valide' => $depassementValide,
            'commentaire_depassement' => $commentaireDepassement,
            'est_plafonne' => $estPlafonne,
            'a_reporter_minutes' => $aReporter,
        ];
    }
}
