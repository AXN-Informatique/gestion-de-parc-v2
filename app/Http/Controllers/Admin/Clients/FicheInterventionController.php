<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use App\Services\Interventions\DonneesFicheIntervention;
use App\Services\Interventions\EnvoiFicheParEmail;
use App\Services\Interventions\PdfFicheIntervention;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Sorties documentaires de la fiche d'intervention : impression et PDF (legacy
 * `clt_tache_print_html.php`, `clt_tache_pdf.php`). L'envoi par e-mail se fait en modale
 * (App\Livewire\EnvoiFicheInterventionModal).
 *
 * Contrôleur dédié : la fiche est un document transverse, pour une demande entière ou
 * un seul compte-rendu. Chaque action a deux routes ; `$intervention` est donc
 * optionnel (`null` sous la demande). Un seul gabarit Blade (`demandes-interventions.fiche`)
 * sert impression et PDF (le legacy avait trois fichiers).
 */
class FicheInterventionController
{
    /**
     * Contenu construit par App\Services\Interventions\DonneesFicheIntervention,
     * partagé avec le portail client (même document des deux côtés).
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
