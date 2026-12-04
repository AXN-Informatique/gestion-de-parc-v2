<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\ClientLogiciel;
use App\Models\ContratMaintenance;
use App\Models\DemandeIntervention;
use App\Models\Poste;
use App\Services\Dashboard\StatistiquesDemandesInterventions;
use Illuminate\Contracts\View\View;

class DashboardController
{
    public function index(StatistiquesDemandesInterventions $statistiques): View
    {
        $contratsARenouvelerQuery = ContratMaintenance::query()->procheEcheance();

        // Demande ouverte (enCours() : ni Terminé, ni Annulé/Refusé, ni Annulé interne),
        // sans état ou créée il y a plus de 48h.
        $demandesAttentionQuery = DemandeIntervention::query()
            ->enCours()
            ->where(function ($query): void {
                $query->whereNull('etat_id')
                    ->orWhere('created_at', '<=', now()->subHours(48));
            });

        return view('admin.dashboard', [
            // Comptés tous clients confondus (visibles avec « manage clients », cf. la vue).
            'nombreDemandesSansEtat' => DemandeIntervention::whereNull('etat_id')->count(),
            'nombreContratsARenouveler' => (clone $contratsARenouvelerQuery)->count(),
            'nombreLicencesEnDepassement' => ClientLogiciel::enDepassement()->count(),
            'nombrePostesGarantieBientotExpiree' => Poste::query()->actifs()->garantieBientotExpiree()->count(),
            'nombreDemandesCreeesSur7Jours' => $statistiques->nombreCreeesDepuis(7),

            // Signaux détaillés, tous clients confondus, pour le bloc « Nécessite
            // votre attention » : limités en nombre, ce sont des pointeurs vers le
            // détail (fiche client), pas un remplacement des listings dédiés.
            'demandesNecessitantAttention' => (clone $demandesAttentionQuery)
                ->with('client')
                ->latest()
                ->limit(5)
                ->get(),
            'contratsAEcheance' => (clone $contratsARenouvelerQuery)
                ->with('client')
                ->orderBy('date_fin')
                ->limit(5)
                ->get(),
            'demandesRecentes' => DemandeIntervention::query()
                ->with(['client', 'etat'])
                ->latest()
                ->limit(6)
                ->get(),

            // Agrégats réels pour les graphiques (une requête GROUP BY chacun).
            'histogrammeDemandesParMois' => $statistiques->histogrammeParMois(),
            'repartitionDemandesParEtat' => $statistiques->repartitionParEtat(),
        ]);
    }
}
