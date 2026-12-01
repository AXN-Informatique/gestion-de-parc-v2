<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Http\Requests\Admin\Clients\InterventionRequest;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use App\Services\Interventions\ListesCompteRendu;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;

/**
 * Modale d'ajout d'un compte-rendu d'intervention (legacy `clt_tache.php`,
 * bloc « compte-rendu »), ouverte par l'événement navigateur
 * `ouvrir-ajout-compte-rendu` depuis la fiche de la demande, la liste de ses
 * comptes-rendus ou la fiche d'un compte-rendu.
 *
 * Mêmes règles que la modification (InterventionRequest::regles() et
 * ::normaliser()). Après l'ajout, redirection vers la fiche du nouveau
 * compte-rendu, où se saisissent ensuite intervenants et fichiers joints —
 * comme après l'ancien écran d'ajout.
 */
class AjoutCompteRenduModal extends Component
{
    public Client $client;

    public DemandeIntervention $demande;

    /**
     * Champs du formulaire, sous les noms des colonnes et de InterventionRequest.
     *
     * @var array<string, mixed>
     */
    public array $champs = [
        'date_realisation' => '',
        'sujet' => '',
        'est_installation' => false,
        'est_maintenance' => false,
        'est_formation' => false,
        'objet_compte_rendu_id' => '',
        'client_logiciel_id' => '',
        'site_id' => '',
        'compte_rendu' => '',
        'pieces_vendues' => '',
        'duree_trajet_minutes' => 0,
        'commentaire_interne' => '',
        'contrat_maintenance_id' => '',
        'hors_decompte_contrat_maintenance' => false,
    ];

    public function mount(Client $client, DemandeIntervention $demande): void
    {
        Gate::authorize('create', Intervention::class);

        $this->client = $client;
        $this->demande = $demande;
    }

    public function enregistrer(): void
    {
        Gate::authorize('create', Intervention::class);

        // Erreurs rangées sous les noms de colonnes : @error('date_realisation').
        $donnees = Validator::make(
            InterventionRequest::normaliser($this->champs),
            InterventionRequest::regles($this->client->id),
            attributes: InterventionRequest::libelles(),
        )->validate();

        // Numérotation incrémentale par demande (legacy : MAX+1 sur les
        // interventions de la demande, ou 1 si aucune).
        $donnees['numero_sequence'] = (int) $this->demande->interventions()->max('numero_sequence') + 1;

        $intervention = $this->demande->interventions()->create($donnees);

        // Agrégat stocké, refait à chaque écriture sur une intervention
        // (cf. DemandeIntervention::rafraichirDureeTotale()).
        $this->demande->rafraichirDureeTotale();

        notify()->success('Le compte-rendu d’intervention a été créé.');

        $this->redirect(route('admin.clients.demandes-interventions.interventions.edit', [$this->client, $this->demande, $intervention]));
    }

    public function render(): View
    {
        return view('livewire.ajout-compte-rendu-modal', app(ListesCompteRendu::class)->pour($this->client, new Intervention));
    }
}
