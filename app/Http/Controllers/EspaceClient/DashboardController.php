<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Models\Client;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Accueil de l'espace client, une fois connecté sur le garde `client`
 * (legacy `index.client.php`).
 *
 * Reprend le bloc central de l'accueil legacy : les demandes d'intervention
 * encore ouvertes du client, les plus récentes en tête (scope
 * DemandeIntervention::scopeEnCours()). Le legacy y ajoutait des raccourcis vers
 * postes/imprimantes/réseau/télécom/procédures/contrats de maintenance — les 5
 * lots du chantier « portail client » (terminé le 2026-09-22) les ont tous
 * repris, la vue porte désormais les cartes de raccourci correspondantes.
 *
 * La liste est volontairement une requête directe plafonnée, et non le listing
 * complet (App\Http\Listings\EspaceClient\DemandesInterventionsListing) : c'est
 * un résumé de tableau de bord, sans pagination, tri ni recherche — ces trois
 * fonctions vivent sur l'écran de liste, vers lequel un lien « tout voir »
 * renvoie.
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

        // Le workflow de validation n'existe que chez un client « complexe »
        // (le seul à disposer d'un second compte, administrateur client) :
        // ailleurs, toute demande est validée d'office à la création.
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
