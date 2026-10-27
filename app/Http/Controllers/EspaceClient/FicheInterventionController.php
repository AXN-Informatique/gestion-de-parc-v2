<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use App\Services\Interventions\DonneesFicheIntervention;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Sorties documentaires de la fiche d'intervention côté portail client :
 * impression navigateur et PDF (legacy `clt_tache_print_html.php` et
 * `clt_tache_pdf.php`).
 *
 * Pas d'envoi par e-mail : côté legacy, `clt_tache_mail.php` est un écran AXN
 * (l'expéditeur est l'intervenant, les destinataires sont les utilisateurs du
 * client) — il reste dans le back-office.
 *
 * Le **même gabarit Blade** que le back-office est rendu ici
 * (`admin.clients.demandes-interventions.fiche`), volontairement : c'est le
 * document que le legacy envoyait déjà au client par e-mail, il ne contient
 * aucune donnée réservée à AXN (pas de `commentaire_interne`, pas de contrat de
 * maintenance, pas de temps par intervenant hors fiche). En faire une copie
 * `espace-client.*` aurait créé deux versions d'un document contractuel, avec la
 * dérive qui va avec. Les données sont construites par le service partagé
 * App\Services\Interventions\DonneesFicheIntervention.
 *
 * Comme partout sur le portail, l'habilitation passe par
 * `Gate::forUser(client connecté)` : `Gate::authorize()` interrogerait le garde
 * par défaut (`web`), vide ici.
 */
class FicheInterventionController
{
    public function __construct(private readonly DonneesFicheIntervention $donneesFiche) {}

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

        return Pdf::loadView(
            'admin.clients.demandes-interventions.fiche',
            $this->donneesFiche->pour($client, $demande, $intervention, pourPdf: true),
        )
            ->setPaper('a4')
            ->stream($this->nomFichierPdf($demande, $intervention));
    }

    /**
     * Client authentifié sur le garde `client` (cf. le docblock de
     * DemandesInterventionsController).
     */
    private function clientConnecte(): Client
    {
        $client = Auth::guard('client')->user();

        abort_unless($client instanceof Client, 403);

        return $client;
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
