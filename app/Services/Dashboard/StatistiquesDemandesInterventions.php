<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Models\DemandeIntervention;
use Illuminate\Support\Carbon;

/**
 * Agrégats des demandes d'intervention affichés sur le tableau de bord, tous
 * clients confondus : histogramme mensuel et répartition par état.
 *
 * Chaque méthode fait une seule requête agrégée (GROUP BY), jamais une requête
 * par mois ou par état. Les libellés d'état viennent d'une jointure sur `etats_taches`
 * dans la même requête.
 */
final class StatistiquesDemandesInterventions
{
    public const NOMBRE_MOIS_HISTOGRAMME = 6;

    /**
     * Nombre d'états détaillés dans la répartition ; les suivants sont regroupés
     * sous « Autres » pour rester lisibles avec les quatre teintes du graphique.
     */
    public const NOMBRE_ETATS_DETAILLES = 4;

    public const LIBELLE_SANS_ETAT = 'Sans état';

    public const LIBELLE_ETAT_NON_REFERENCE = 'État non référencé';

    public const LIBELLE_AUTRES_ETATS = 'Autres';

    /**
     * Nombre de demandes créées par mois sur les N derniers mois, mois en cours
     * compris, du plus ancien au plus récent.
     *
     * @return array{labels: list<string>, values: list<int>}
     */
    public function histogrammeParMois(): array
    {
        $premierMois = now()->startOfMonth()->subMonths(self::NOMBRE_MOIS_HISTOGRAMME - 1);

        $comptesParMois = DemandeIntervention::query()
            ->where('created_at', '>=', $premierMois)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') AS mois, COUNT(*) AS total")
            ->groupByRaw("DATE_FORMAT(created_at, '%Y-%m')")
            ->pluck('total', 'mois');

        $labels = [];
        $values = [];

        for ($decalage = 0; $decalage < self::NOMBRE_MOIS_HISTOGRAMME; $decalage++) {
            $mois = $premierMois->copy()->addMonths($decalage);

            $labels[] = $mois->copy()->isoFormat('MMM YY');
            $values[] = (int) ($comptesParMois[$mois->format('Y-m')] ?? 0);
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * Nombre de demandes par état, du plus fréquent au moins fréquent. La
     * demande sans état est un segment à part entière ; au-delà de
     * NOMBRE_ETATS_DETAILLES, les états restants sont additionnés sous « Autres ».
     *
     * @return list<array{label: string, value: int}>
     */
    public function repartitionParEtat(): array
    {
        $lignes = DemandeIntervention::query()
            ->leftJoin('etats_taches', 'etats_taches.id', '=', 'demandes_interventions.etat_id')
            ->selectRaw('demandes_interventions.etat_id AS etat_id, etats_taches.libelle AS libelle, COUNT(*) AS total')
            ->groupBy('demandes_interventions.etat_id', 'etats_taches.libelle')
            ->toBase()
            ->get();

        $parLibelle = [];

        foreach ($lignes as $ligne) {
            $libelle = match (true) {
                $ligne->etat_id === null => self::LIBELLE_SANS_ETAT,
                $ligne->libelle === null => self::LIBELLE_ETAT_NON_REFERENCE,
                default => (string) $ligne->libelle,
            };

            $parLibelle[$libelle] = ($parLibelle[$libelle] ?? 0) + (int) $ligne->total;
        }

        // Départage les ex æquo par libellé : l'ordre des groupes renvoyé par la base
        // n'est pas garanti, le rendu doit rester stable.
        uksort($parLibelle, fn (string $a, string $b): int => [$parLibelle[$b], $a] <=> [$parLibelle[$a], $b]);

        $segments = [];
        $autres = 0;

        foreach ($parLibelle as $libelle => $total) {
            if (\count($segments) < self::NOMBRE_ETATS_DETAILLES) {
                $segments[] = ['label' => (string) $libelle, 'value' => $total];

                continue;
            }

            $autres += $total;
        }

        if ($autres > 0) {
            $segments[] = ['label' => self::LIBELLE_AUTRES_ETATS, 'value' => $autres];
        }

        return $segments;
    }

    /**
     * Demandes créées depuis N jours (fenêtre glissante, maintenant inclus).
     */
    public function nombreCreeesDepuis(int $nombreJours = 7): int
    {
        return DemandeIntervention::query()
            ->where('created_at', '>=', Carbon::now()->subDays($nombreJours))
            ->count();
    }
}
