<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Http\Requests\Admin\Clients\DemandeInterventionRequest;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Services\DemandesInterventions\ListesDemandeIntervention;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;

/**
 * Modale « Nouvelle demande d'intervention » (legacy `clt_tache.php` en création),
 * ouverte par l'événement navigateur `ouvrir-ajout-demande` depuis la fiche client,
 * la liste des demandes du client et la fiche d'une demande.
 *
 * Mêmes règles que la modification (DemandeInterventionRequest::regles()) et mêmes
 * défauts que le legacy : « Mineur » et date du jour. Pas de bloc « Validation
 * client » (une demande neuve n'est jamais validée). Le numéro de ticket est
 * attribué à l'enregistrement ; redirection vers la fiche de la demande.
 */
class AjoutDemandeInterventionModal extends Component
{
    public Client $client;

    /**
     * @var array<string, mixed>
     */
    public array $champs = [];

    public function mount(Client $client): void
    {
        Gate::authorize('create', DemandeIntervention::class);

        $this->client = $client;
        $this->champs = [
            'titre' => '',
            'date_demande' => now()->toDateString(),
            'objet' => 'Mineur',
            'etat_id' => '',
            'elementable_type' => '',
            'elementable_id' => '',
            'lieu_intervention' => '',
            'site_geographique' => '',
            'numero_affaire' => '',
            'nom_demandeur' => '',
            'demandeur_axn' => '',
            'service_id' => '',
            'description' => '',
        ];
    }

    public function enregistrer(): void
    {
        Gate::authorize('create', DemandeIntervention::class);

        // Champs vides ramenés à null, comme DemandeInterventionRequest::prepareForValidation().
        $donnees = array_map(
            fn (mixed $valeur): mixed => $valeur === '' ? null : $valeur,
            $this->champs,
        );

        $valides = Validator::make(
            $donnees,
            DemandeInterventionRequest::regles($this->client->id, $donnees['elementable_type']),
            DemandeInterventionRequest::messagesPersonnalises(),
            DemandeInterventionRequest::libelles(),
        )->validate();

        // Numérotation incrémentale par client (legacy : MAX+1).
        $valides['numero_ticket_client'] = DemandeIntervention::prochainNumeroPour($this->client);

        $demande = $this->client->demandesInterventions()->create($valides);

        notify()->success('La demande d’intervention a été créée.');

        $this->redirect(route('admin.clients.demandes-interventions.edit', [$this->client, $demande]));
    }

    public function render(): View
    {
        return view('livewire.ajout-demande-intervention-modal', [
            ...ListesDemandeIntervention::pour($this->client),
            'niveaux' => ListesDemandeIntervention::NIVEAUX,
        ]);
    }
}
