<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\ModeEnvoiCompteRendu;
use App\Http\Requests\Admin\Clients\ContratMaintenanceRequest;
use App\Models\Client;
use App\Models\ContratMaintenance;
use App\Models\EtatContratMaintenance;
use App\Models\ModePaiement;
use App\Models\PeriodiciteContratMaintenance;
use App\Models\TypeContratMaintenance;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;

/**
 * Modale « Ajouter un contrat de maintenance » (legacy `contrat_maintenance.php`
 * en création), ouverte par l'événement navigateur `ouvrir-ajout-contrat` depuis
 * la liste des contrats du client et la fiche d'un contrat.
 *
 * Mêmes règles que la modification (ContratMaintenanceRequest::regles()) et mêmes
 * défauts que le legacy (plafonné, dépassement facturable, durées à 0). Durées
 * saisies en heures + minutes, recomposées en minutes. Les sites couverts se
 * rattachent sur la fiche du contrat, où la modale redirige.
 */
class AjoutContratMaintenanceModal extends Component
{
    public Client $client;

    /**
     * @var array<string, mixed>
     */
    public array $champs = [];

    public function mount(Client $client): void
    {
        Gate::authorize('create', ContratMaintenance::class);

        $this->client = $client;
        $this->champs = [
            'numero_contrat' => '',
            'intitule' => '',
            'type_id' => '',
            'etat_id' => '',
            'date_debut' => '',
            'date_fin' => '',
            'duree_mois' => '',
            'commentaire_contractuel' => '',
            'commentaire_interne' => '',
            'prix_forfait' => '',
            'periodicite_id' => '',
            'paiement_id' => '',
            'prix_unitaire_ht' => '',
            'est_plafonne' => true,
            'depassement_facturable' => true,
            'prix_heure_hors_forfait' => '',
            'acces_telemaintenance' => false,
            'mode_envoi' => '',
            'email_envoi_compte_rendu' => '',
        ];

        foreach (array_keys(ContratMaintenanceRequest::DUREES_HEURES_MINUTES) as $champ) {
            $this->champs[$champ.'_h'] = '0';
            $this->champs[$champ.'_m'] = '0';
        }
    }

    public function enregistrer(): void
    {
        Gate::authorize('create', ContratMaintenance::class);

        // Champs vides ramenés à null, comme les transmet un formulaire classique.
        $donnees = array_map(
            fn (mixed $valeur): mixed => $valeur === '' ? null : $valeur,
            $this->champs,
        );

        foreach (['est_plafonne', 'depassement_facturable', 'acces_telemaintenance'] as $case) {
            $donnees[$case] = (bool) $this->champs[$case];
        }

        // Durée mal formée : 0 ici, l'erreur est portée par le champ `_h` / `_m`
        // (même comportement que ContratMaintenanceRequest::prepareForValidation()).
        foreach (array_keys(ContratMaintenanceRequest::DUREES_HEURES_MINUTES) as $champ) {
            $donnees[$champ] = ContratMaintenanceRequest::minutesDepuisHeuresMinutes(
                $this->champs[$champ.'_h'],
                $this->champs[$champ.'_m'],
            ) ?? 0;
        }

        $valides = Validator::make(
            $donnees,
            ContratMaintenanceRequest::regles($this->client->id),
            attributes: ContratMaintenanceRequest::libelles(),
        )->validate();

        $contrat = $this->client->contratsMaintenance()->create(array_filter(
            $valides,
            fn (string $champ): bool => ! str_ends_with($champ, '_h') && ! str_ends_with($champ, '_m'),
            ARRAY_FILTER_USE_KEY,
        ));

        notify()->success('Le contrat de maintenance a été créé.');

        $this->redirect(route('admin.clients.contrats-maintenance.edit', [$this->client, $contrat]));
    }

    public function render(): View
    {
        return view('livewire.ajout-contrat-maintenance-modal', [
            'types' => TypeContratMaintenance::options(),
            'etats' => EtatContratMaintenance::options(),
            'periodicites' => PeriodiciteContratMaintenance::options(),
            'paiements' => ModePaiement::options(),
            'modesEnvoi' => ModeEnvoiCompteRendu::options(),
        ]);
    }
}
