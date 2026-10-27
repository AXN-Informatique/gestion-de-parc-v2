<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Requests\Admin\Clients\EnvoiFicheInterventionRequest;
use App\Mail\FicheIntervention as FicheInterventionMail;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use App\Services\Interventions\DonneesFicheIntervention;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Sorties documentaires de la fiche d'intervention : impression, PDF et envoi
 * par e-mail (legacy `clt_tache_print_html.php`, `clt_tache_pdf.php` et
 * `clt_tache_mail.php`).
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
 * C'est ce qui impose ici de placer le FormRequest avant lui dans la signature
 * de `sendMail()`, contrairement au reste du domaine où il vient en dernier.
 *
 * Un seul gabarit Blade (`demandes-interventions.fiche`) sert l'impression
 * navigateur et le PDF, là où le legacy entretenait trois fichiers quasi
 * identiques (`clt_tache_print.php`, `clt_tache_print_html.php`,
 * `clt_tache_demande_print.php`).
 *
 * **Écarts assumés, documentés :**
 * - L'expéditeur n'est plus une adresse librement saisie : le mail part de
 *   l'adresse applicative (`mail.from`), avec l'intervenant connecté en
 *   « répondre à » et, s'il le demande, en copie cachée. Le legacy laissait
 *   écrire n'importe quel `From`, ce qu'un SMTP authentifié refuse aujourd'hui.
 * - Les intervenants affectés restent affichés comme ailleurs dans le domaine
 *   (« Intervenant non repris » tant que `t98_intervenant` n'est pas importé
 *   dans `users`, cf. InterventionsController).
 */
class FicheInterventionController
{
    /**
     * Le contenu du gabarit est construit par un service partagé avec le portail
     * client (App\Services\Interventions\DonneesFicheIntervention) : la fiche est
     * le même document des deux côtés.
     */
    public function __construct(private readonly DonneesFicheIntervention $donneesFiche) {}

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

        return Pdf::loadView(
            'admin.clients.demandes-interventions.fiche',
            $this->donneesFiche->pour($client, $demande, $intervention, pourPdf: true),
        )
            ->setPaper('a4')
            ->stream($this->nomFichierPdf($demande, $intervention));
    }

    /**
     * Formulaire d'envoi de la fiche par e-mail (legacy `clt_tache_mail.php`,
     * réservé aux intervenants AXN).
     */
    public function mailForm(Client $client, DemandeIntervention $demande, ?Intervention $intervention = null): View
    {
        Gate::authorize('update', $demande);

        return view('admin.clients.demandes-interventions.envoi-mail', [
            'client' => $client,
            'demande' => $demande,
            'intervention' => $intervention,
            'expediteur' => Auth::user(),
            // Liste déroulante du legacy : utilisateurs actifs du client dont
            // l'adresse e-mail est renseignée.
            'destinatairesProposes' => $client->utilisateurs()
                ->actifs()
                ->whereNotNull('email')
                ->where('email', '!=', '')
                ->orderBy('nom')
                ->orderBy('prenom')
                ->get(),
            'objetParDefaut' => $this->objetParDefaut($client, $demande, $intervention),
            // Réglage applicatif reprenant l'unique ligne de la table
            // `parametres` du legacy (onglet Paramètres › Gestion de parc).
            'messageParDefaut' => (string) settings('message_mail_envoi_fiche_intervention', ''),
            'nomFichierPdf' => $this->nomFichierPdf($demande, $intervention),
            'fichiersJoignables' => $this->fichiersJoignables($demande, $intervention),
        ]);
    }

    /**
     * Envoi effectif : génère le PDF, joint les fichiers cochés, envoie le mail
     * et historise la trace d'envoi sur les comptes-rendus concernés.
     */
    public function sendMail(
        Client $client,
        DemandeIntervention $demande,
        EnvoiFicheInterventionRequest $request,
        ?Intervention $intervention = null,
    ): RedirectResponse {
        Gate::authorize('update', $demande);

        $destinataires = $request->destinatairesNormalises();

        $pdf = Pdf::loadView(
            'admin.clients.demandes-interventions.fiche',
            $this->donneesFiche->pour($client, $demande, $intervention, pourPdf: true, envoiEnCours: true),
        )
            ->setPaper('a4')
            ->output();

        // Les fichiers cochés sont réduits à ceux réellement proposés par le
        // formulaire : un id étranger à la demande ne peut pas être joint.
        $identifiants = $request->validated('fichiers', []);
        $fichiers = $this->fichiersJoignables($demande, $intervention)
            ->filter(fn (Media $media): bool => \in_array((string) $media->getKey(), array_map(strval(...), $identifiants), true));

        Mail::send(new FicheInterventionMail(
            objet: $request->validated('objet'),
            message: $request->validated('message'),
            destinataires: $destinataires,
            repondreA: Auth::user(),
            copieCachee: (bool) $request->validated('copie_expediteur'),
            pdf: $pdf,
            nomPdf: $this->nomFichierPdf($demande, $intervention),
            fichiers: $fichiers,
        ));

        $this->historiserEnvoi($demande, $intervention, $request->destinatairesTexte());

        notify()->success('La fiche d’intervention a été envoyée par e-mail.');

        return redirect()->route(
            $intervention instanceof Intervention
                ? 'admin.clients.demandes-interventions.interventions.edit'
                : 'admin.clients.demandes-interventions.edit',
            $intervention instanceof Intervention ? [$client, $demande, $intervention] : [$client, $demande],
        );
    }

    /**
     * Fichiers joints proposés en pièces jointes du mail : ceux du compte-rendu
     * ciblé, ou ceux de tous les comptes-rendus de la demande (legacy
     * `clt_tache_mail.php`, qui ne propose jamais les fichiers de la demande).
     *
     * @return Collection<int, Media>
     */
    private function fichiersJoignables(DemandeIntervention $demande, ?Intervention $intervention): Collection
    {
        if ($intervention instanceof Intervention) {
            return $intervention->fichiersJoints()->collect();
        }

        return $demande->interventions()
            ->orderBy('numero_sequence')
            ->get()
            ->flatMap(fn (Intervention $compteRendu): Collection => $compteRendu->fichiersJoints()->collect());
    }

    /**
     * Objet pré-rempli du mail (legacy : raison sociale + n° de fiche + titre).
     */
    private function objetParDefaut(Client $client, DemandeIntervention $demande, ?Intervention $intervention): string
    {
        $numero = (string) $demande->numero_ticket_client;

        if ($intervention instanceof Intervention) {
            $numero .= '-'.$intervention->numero_sequence;
        }

        return mb_strtoupper((string) $client->raison_sociale)
            .' - Fiche d’intervention n°'.$numero
            .($demande->titre ? ' ('.$demande->titre.')' : '');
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

    /**
     * Trace de l'envoi sur les comptes-rendus (legacy `date_mail` /
     * `destinataires_mail`) : le seul compte-rendu ciblé, ou tous ceux de la
     * demande quand l'envoi part de la fiche demande (legacy
     * `id_intervention <= max_id_intervention`, soit toutes les interventions
     * présentes dans le document envoyé).
     */
    private function historiserEnvoi(
        DemandeIntervention $demande,
        ?Intervention $intervention,
        string $destinataires,
    ): void {
        $trace = [
            'date_envoi_mail' => Carbon::today(),
            'destinataires_mail' => $destinataires,
        ];

        if ($intervention instanceof Intervention) {
            $intervention->update($trace);

            return;
        }

        $demande->interventions()->get()->each(
            fn (Intervention $compteRendu) => $compteRendu->update($trace)
        );
    }
}
