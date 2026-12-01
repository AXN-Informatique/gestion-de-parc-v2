<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use App\Models\User;
use App\Services\Interventions\EnvoiFicheParEmail;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * Modale d'envoi de la fiche d'intervention par e-mail, ouverte depuis la
 * fiche d'une demande ou d'un compte-rendu (bouton « Envoyer par e-mail »,
 * événement navigateur `ouvrir-envoi-fiche`).
 *
 * L'affichage est piloté par Alpine (ouverture, fermeture, Échap, focus
 * maintenu dans la modale) ; Livewire porte le formulaire, sa validation et
 * l'envoi, délégué à App\Services\Interventions\EnvoiFicheParEmail. Après
 * l'envoi, la page est rechargée : le message de confirmation s'affiche et la
 * mention « Envoi au client » de la fiche est à jour.
 */
class EnvoiFicheInterventionModal extends Component
{
    public Client $client;

    public DemandeIntervention $demande;

    public ?Intervention $intervention = null;

    /**
     * @var array<int, string>
     */
    public array $destinatairesUtilisateurs = [];

    public string $destinataires = '';

    public string $objet = '';

    public string $message = '';

    public bool $copieExpediteur = false;

    /**
     * @var array<int, string>
     */
    public array $fichiers = [];

    public function mount(Client $client, DemandeIntervention $demande, ?Intervention $intervention, EnvoiFicheParEmail $envoi): void
    {
        Gate::authorize('update', $demande);

        $this->client = $client;
        $this->demande = $demande;
        $this->intervention = $intervention;
        $this->objet = $envoi->objetParDefaut($client, $demande, $intervention);
        $this->message = $envoi->messageParDefaut();

        // Tous les fichiers proposés sont cochés par défaut, comme le formulaire
        // précédent.
        $this->fichiers = $envoi->fichiersJoignables($demande, $intervention)
            ->map(fn ($media): string => (string) $media->getKey())
            ->all();
    }

    public function envoyer(EnvoiFicheParEmail $envoi): void
    {
        Gate::authorize('update', $this->demande);

        $this->validate([
            'destinataires' => ['nullable', 'string', 'max:2000'],
            'destinatairesUtilisateurs' => ['array'],
            'destinatairesUtilisateurs.*' => ['string', 'max:250'],
            'objet' => ['required', 'string', 'max:250'],
            'message' => ['required', 'string', 'max:65535'],
            'copieExpediteur' => ['boolean'],
            'fichiers' => ['array'],
            'fichiers.*' => ['integer'],
        ], attributes: [
            'destinataires' => '« destinataires »',
            'objet' => '« objet »',
            'message' => '« message »',
        ]);

        $entrees = $envoi->entrees($this->destinatairesUtilisateurs, $this->destinataires);

        $erreurs = $envoi->erreursDestinataires($entrees);

        if ($erreurs !== []) {
            foreach ($erreurs as $erreur) {
                $this->addError('destinataires', $erreur);
            }

            return;
        }

        /** @var User $expediteur */
        $expediteur = Auth::user();

        $envoi->envoyer(
            $this->client,
            $this->demande,
            $this->intervention,
            $expediteur,
            $entrees,
            $this->objet,
            $this->message,
            $this->copieExpediteur,
            $this->fichiers,
        );

        notify()->success('La fiche d’intervention a été envoyée par e-mail.');

        $this->redirect($this->intervention instanceof Intervention
            ? route('admin.clients.demandes-interventions.interventions.edit', [$this->client, $this->demande, $this->intervention])
            : route('admin.clients.demandes-interventions.edit', [$this->client, $this->demande]));
    }

    public function render(): View
    {
        $envoi = app(EnvoiFicheParEmail::class);

        return view('livewire.envoi-fiche-intervention-modal', [
            'expediteur' => Auth::user(),
            'destinatairesProposes' => $envoi->destinatairesProposes($this->client),
            'fichiersJoignables' => $envoi->fichiersJoignables($this->demande, $this->intervention),
            'nomFichierPdf' => $envoi->nomFichierPdf($this->demande, $this->intervention),
            'urlPdf' => $this->intervention instanceof Intervention
                ? route('admin.clients.demandes-interventions.interventions.fiche.pdf', [$this->client, $this->demande, $this->intervention])
                : route('admin.clients.demandes-interventions.fiche.pdf', [$this->client, $this->demande]),
        ]);
    }
}
