<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Models\Client;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

/**
 * Accueil de l'espace client (legacy `index.client.php`) : demandes d'intervention encore ouvertes du client, les plus récentes en tête (DemandeIntervention::enCours()).
 * Requête directe plafonnée, pas le listing complet (ni pagination, tri ni recherche) ; un lien « tout voir » renvoie à la liste.
 */
class DashboardController
{
    /**
     * Nombre maximum de demandes affichées dans le résumé.
     */
    private const int LIMITE_DEMANDES_EN_COURS = 10;

    public function index(): View
    {
        $client = Auth::guard('client')->user();

        abort_unless($client instanceof Client, 403);

        // Workflow de validation réservé au client « complexe » (second compte administrateur) ; ailleurs, toute demande est validée d'office.
        $avecValidation = $client->est_complexe === true;

        return view('espace-client.dashboard', [
            'client' => $client,
            'estAdministrateur' => session('espace_client.est_administrateur') === true,
            'nombreDemandesEnCours' => $client->demandesInterventions()->enCours()->count(),
            'demandesEnCours' => $client->demandesInterventions()
                ->enCours()
                ->with(['etat', 'elementable'])
                ->withCount('interventions')
                // Même ordre que la liste complète : la demande la plus récente
                // en tête, le n° de ticket départageant les ex æquo du jour.
                ->orderByDesc('date_demande')
                ->orderByDesc('numero_ticket_client')
                ->limit(self::LIMITE_DEMANDES_EN_COURS)
                ->get(),
            'limiteDemandesEnCours' => self::LIMITE_DEMANDES_EN_COURS,
            'avecValidation' => $avecValidation,
            'demandesNonLues' => $avecValidation
                ? $client->demandesInterventions()->whereNull('validee_par_administrateur')->count()
                : 0,
        ]);
    }
}
