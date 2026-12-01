<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use App\Services\Interventions\DonneesFicheIntervention;
use App\Services\Interventions\EnvoiFicheParEmail;
use App\Services\Interventions\PdfFicheIntervention;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Sorties documentaires de la fiche d'intervention : impression et PDF (legacy
 * `clt_tache_print_html.php` et `clt_tache_pdf.php`). L'envoi par e-mail
 * (`clt_tache_mail.php`) se fait depuis une modale,
 * App\Livewire\EnvoiFicheInterventionModal.
 *
 * Contrôleur dédié plutôt que méthodes ajoutées à InterventionsController : la
 * fiche n'est pas la ressource « compte-rendu », c'est un document transverse
 * qui se rend aussi bien pour une demande entière que pour un seul de ses
 * comptes-rendus — même parti pris que ContratMaintenanceSyntheseController,
 * détaché de ContratsMaintenanceController pour la même raison.
 *
 * Chaque action existe en deux routes, l'une sous la demande et l'autre sous un
 * compte-rendu précis : `$intervention` est donc un paramètre optionnel, résolu
 * par le binding implicite quand la route le porte et laissé à `null` sinon.
 *
 * Un seul gabarit Blade (`demandes-interventions.fiche`) sert l'impression
 * navigateur et le PDF, là où le legacy entretenait trois fichiers quasi
 * identiques (`clt_tache_print.php`, `clt_tache_print_html.php`,
 * `clt_tache_demande_print.php`).
 */
class FicheInterventionController
{
    /**
     * Le contenu du gabarit est construit par un service partagé avec le portail
     * client (App\Services\Interventions\DonneesFicheIntervention) : la fiche est
     * le même document des deux côtés.
     */
    public function __construct(
        private readonly DonneesFicheIntervention $donneesFiche,
        private readonly PdfFicheIntervention $pdfFiche,
        private readonly EnvoiFicheParEmail $envoi,
    ) {}

    /**
     * Fiche au format HTML, mise en page pour l'impression navigateur.
     */
    public function show(Client $client, DemandeIntervention $demande, ?Intervention $intervention = null): View
    {
        Gate::authorize('view', $demande);

        return view('admin.clients.demandes-interventions.fiche', $this->donneesFiche->pour($client, $demande, $intervention));
    }

    /**
     * Même fiche, rendue en PDF (legacy `clt_tache_pdf.php`, sortie navigateur).
     */
    public function pdf(Client $client, DemandeIntervention $demande, ?Intervention $intervention = null): Response
    {
        Gate::authorize('view', $demande);

        return $this->pdfFiche
            ->generer($this->donneesFiche->pour($client, $demande, $intervention, pourPdf: true))
            ->stream($this->envoi->nomFichierPdf($demande, $intervention));
    }
}
