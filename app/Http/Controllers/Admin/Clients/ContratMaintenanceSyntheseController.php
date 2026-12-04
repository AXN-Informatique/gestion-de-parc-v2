<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Models\Client;
use App\Models\ContratMaintenance;
use App\Services\ContratsMaintenance\CalculSyntheseContratMaintenance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Recalcul du solde d'un contrat de maintenance. Le suivi mensuel (legacy
 * `contrat_maintenance_pdf.php`, `suivi_cm_csv.php`) s'affiche sur la fiche du contrat.
 *
 * L'affichage lit `historiques_solde_contrat_maintenance` sans jamais recalculer
 * (le legacy réécrivait l'historique à chaque consultation de PDF). Le recalcul est
 * un geste explicite (`recalculer()`). Le calcul appartient au seul service
 * App\Services\ContratsMaintenance\CalculSyntheseContratMaintenance.
 */
class ContratMaintenanceSyntheseController
{
    public function __construct(
        private readonly CalculSyntheseContratMaintenance $calcul,
    ) {}

    /**
     * Recalcule et persiste le solde sur toute la durée du contrat. Les champs saisis
     * manuellement (excédent facturé, validation, commentaire, plafonnement) sont conservés.
     */
    public function recalculer(Client $client, ContratMaintenance $contrat): RedirectResponse
    {
        // Le paramètre doit s'appeler `$contrat` (slug de route `{contrat}`) : sinon le
        // binding implicite échoue silencieusement (modèle vide).
        $contratMaintenance = $contrat;

        Gate::authorize('update', $contratMaintenance);

        $this->calcul->calculer($contratMaintenance);

        notify()->success('Le solde du contrat a été recalculé.');

        // Retour sur le panneau « Suivi du solde » de la fiche.
        return to_route('admin.clients.contrats-maintenance.edit', [$client, $contratMaintenance])->withFragment('suivi-solde');
    }
}
