<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use App\Models\Client;
use App\Models\ElementReseau;
use App\Models\ElementTelecom;
use App\Models\EtatTache;
use App\Models\Imprimante;
use App\Models\Poste;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation d'une demande d'intervention (legacy `clt_tache.php`, `CheckForm()` JavaScript).
 * Le legacy ne contrôlait que la date de demande (jj/mm/aaaa) et l'élément du parc dès qu'un type de matériel est coché. Le titre reste facultatif (556 demandes sur 46021 en sont dépourvues) : l'exiger serait un changement fonctionnel.
 * Les quatre FK exclusives du legacy sont une relation polymorphique : `elementable_id` est exigé dès qu'un `elementable_type` est choisi.
 * Appartenance ajoutée (IDOR) : l'élément, le service et l'état doivent appartenir au client de la route / à `etats_taches`.
 */
class DemandeInterventionRequest extends FormRequest
{
    /**
     * Types d'éléments du parc sur lesquels une demande peut porter, et la table
     * où vérifier l'appartenance au client.
     *
     * @var array<class-string, string>
     */
    public const ELEMENTS = [
        Poste::class => 'postes',
        Imprimante::class => 'imprimantes',
        ElementReseau::class => 'elements_reseau',
        ElementTelecom::class => 'elements_telecom',
    ];

    public function rules(): array
    {
        $client = $this->route('client');

        return self::regles($client instanceof Client ? $client->id : 0, $this->input('elementable_type'));
    }

    /**
     * Règles d'une demande, partagées avec la modale d'ajout
     * (App\Livewire\AjoutDemandeInterventionModal).
     *
     * @return array<string, mixed>
     */
    public static function regles(int $clientId, mixed $type): array
    {
        $table = \is_string($type) ? (self::ELEMENTS[$type] ?? null) : null;

        return [
            // `numero_ticket_client` n'est pas accepté du formulaire : calculé par le contrôleur (MAX+1 sur les
            // demandes du client), affiché en lecture seule.
            'titre' => ['nullable', 'string', 'max:205'],

            'elementable_type' => ['nullable', Rule::in(array_keys(self::ELEMENTS))],
            'elementable_id' => [
                'nullable',
                'required_with:elementable_type',
                'integer',
                // La table cible dépend du type choisi ; sans type valide, pas de règle d'appartenance
                // (`elementable_type` est déjà rejeté plus haut).
                ...($table !== null
                    ? [Rule::exists($table, 'id')->where('client_id', $clientId)]
                    : []),
            ],

            'date_demande' => ['required', 'date'],
            'nom_demandeur' => ['nullable', 'string', 'max:50'],
            'service_id' => [
                'nullable',
                'integer',
                Rule::exists('services', 'id')->where('client_id', $clientId),
            ],
            'numero_affaire' => ['nullable', 'string', 'max:100'],
            'lieu_intervention' => ['nullable', 'string', 'max:250'],
            'site_geographique' => ['nullable', 'string', 'max:250'],
            'objet' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:65535'],
            'demandeur_axn' => ['nullable', 'string', 'max:250'],
            'etat_id' => [
                'nullable',
                'integer',
                Rule::exists(EtatTache::class, 'id'),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Une liste déroulante laissée sur « — » poste une chaîne vide : elle
        // vaut « non renseigné », pas 0.
        $this->merge([
            'elementable_type' => $this->filled('elementable_type') ? $this->input('elementable_type') : null,
            'elementable_id' => $this->filled('elementable_id') ? $this->input('elementable_id') : null,
            'service_id' => $this->filled('service_id') ? $this->input('service_id') : null,
            'etat_id' => $this->filled('etat_id') ? $this->input('etat_id') : null,
        ]);
    }

    public function attributes(): array
    {
        return self::libelles();
    }

    /**
     * @return array<string, string>
     */
    public static function libelles(): array
    {
        return [
            'titre' => '« titre »',
            'elementable_type' => '« type de matériel »',
            'elementable_id' => '« matériel concerné »',
            'date_demande' => '« date de demande »',
            'nom_demandeur' => '« demandeur »',
            'service_id' => '« service »',
            'numero_affaire' => '« n° d’affaire »',
            'lieu_intervention' => '« lieu d’intervention »',
            'site_geographique' => '« site géographique »',
            'objet' => '« niveau du problème »',
            'description' => '« description »',
            'demandeur_axn' => '« demandeur AXN »',
            'etat_id' => '« état »',
        ];
    }

    public function messages(): array
    {
        return self::messagesPersonnalises();
    }

    /**
     * @return array<string, string>
     */
    public static function messagesPersonnalises(): array
    {
        return [
            'elementable_id.required_with' => 'Merci de choisir le matériel concerné.',
        ];
    }
}
