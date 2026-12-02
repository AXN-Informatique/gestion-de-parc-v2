<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Http\Requests\Admin\Clients\ClientRequest;
use App\Models\Client;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;

/**
 * Modale d'ajout d'un client (legacy `clt.php` en création), ouverte par
 * l'événement navigateur `ouvrir-ajout-client` depuis la liste des clients et
 * la fiche d'un client.
 *
 * Mêmes règles que la modification (ClientRequest::regles()). Les champs du
 * compte administrateur client n'apparaissent qu'en mode « Administrateur +
 * Utilisateur ». La date de création est fixée au jour de l'insertion, comme
 * dans le legacy. Après l'ajout, redirection vers la fiche du nouveau client,
 * où se gèrent ensuite sites, services, utilisateurs et parc.
 */
class AjoutClientModal extends Component
{
    /**
     * @var array<string, mixed>
     */
    public array $champs = [
        'raison_sociale' => '',
        'code_prospect' => '',
        'adresse' => '',
        'code_postal' => '',
        'ville' => '',
        'telephone' => '',
        'fax' => '',
        'site_web' => '',
        'email' => '',
        'email_complementaire' => '',
        'identifiant_connexion' => '',
        'mot_de_passe' => '',
        'est_complexe' => false,
        'identifiant_connexion_administrateur' => '',
        'mot_de_passe_administrateur' => '',
        'email_administrateur' => '',
        'intervenant_validateur_id' => '',
        'date_validation' => '',
    ];

    public function mount(): void
    {
        Gate::authorize('create', Client::class);
    }

    public function enregistrer(): void
    {
        Gate::authorize('create', Client::class);

        // Champs vides ramenés à null, comme les transmet un formulaire classique.
        $donnees = array_map(
            fn (mixed $valeur): mixed => $valeur === '' ? null : $valeur,
            $this->champs,
        );
        $donnees['est_complexe'] = (bool) $this->champs['est_complexe'];

        $valides = Validator::make(
            $donnees,
            ClientRequest::regles(null, $donnees['est_complexe']),
            attributes: ClientRequest::libelles(),
        )->validate();

        // Hors mode « Administrateur + Utilisateur », le compte administrateur
        // n'est pas affiché : rien n'en est enregistré.
        if (! $valides['est_complexe']) {
            $valides = Arr::except($valides, ['identifiant_connexion_administrateur', 'mot_de_passe_administrateur', 'email_administrateur']);
        }

        // Le legacy fixait la date de création au jour de l'insertion.
        $valides['date_creation'] = now()->toDateString();

        $client = Client::create(array_filter(
            $valides,
            fn (mixed $valeur, string $champ): bool => ! (\in_array($champ, ['mot_de_passe', 'mot_de_passe_administrateur'], true) && $valeur === null),
            ARRAY_FILTER_USE_BOTH,
        ));

        notify()->success('Le client a été créé.');

        $this->redirect(route('admin.clients.edit', $client));
    }

    public function render(): View
    {
        return view('livewire.ajout-client-modal', [
            'intervenants' => User::query()
                ->orderBy('lastname')
                ->orderBy('firstname')
                ->get()
                ->pluck('name', 'id')
                ->all(),
        ]);
    }
}
