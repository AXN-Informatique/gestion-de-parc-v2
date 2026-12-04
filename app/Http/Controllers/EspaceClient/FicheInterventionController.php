<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Http\Controllers\EspaceClient\Concerns\PortailClient;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use App\Services\Interventions\DonneesFicheIntervention;
use App\Services\Interventions\PdfFicheIntervention;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Sorties documentaires de la fiche d'intervention côté portail : impression navigateur et PDF (legacy `clt_tache_print_html.php` et `clt_tache_pdf.php`).
 * Pas d'envoi par e-mail : `clt_tache_mail.php` est un écran AXN, il reste dans le back-office.
 * Même gabarit Blade que le back-office (`admin.clients.demandes-interventions.fiche`), volontairement : aucune donnée réservée à AXN, et une copie `espace-client.*` ferait dériver un document contractuel. Données : App\Services\Interventions\DonneesFicheIntervention.
 * Habilitation par `Gate::forUser(client connecté)` (cf. App\Http\Controllers\EspaceClient\Concerns\PortailClient).
 */
class FicheInterventionController
{
    use PortailClient;

    public function __construct(
        private readonly DonneesFicheIntervention $donneesFiche,
        private readonly PdfFicheIntervention $pdfFiche,
    ) {}

    /**
     * Fiche au format HTML, mise en page pour l'impression navigateur.
     */
    public function show(DemandeIntervention $demande, ?Intervention $intervention = null): View
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('view', $demande);

        return view(
            'admin.clients.demandes-interventions.fiche',
            $this->donneesFiche->pour($client, $demande, $intervention),
        );
    }

    /**
     * Même fiche, rendue en PDF.
     */
    public function pdf(DemandeIntervention $demande, ?Intervention $intervention = null): Response
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('view', $demande);

        return $this->pdfFiche->generer($this->donneesFiche->pour($client, $demande, $intervention, pourPdf: true))->stream($this->nomFichierPdf($demande, $intervention));
    }

    /**
     * Nom du PDF (legacy `fiche-intervention-<n° fiche>[-<n° CR>].pdf`).
     */
    private function nomFichierPdf(DemandeIntervention $demande, ?Intervention $intervention): string
    {
        $numero = (string) $demande->numero_ticket_client;

        if ($intervention instanceof Intervention) {
            $numero .= '-'.$intervention->numero_sequence;
        }

        return 'fiche-intervention-'.$numero.'.pdf';
    }
}
