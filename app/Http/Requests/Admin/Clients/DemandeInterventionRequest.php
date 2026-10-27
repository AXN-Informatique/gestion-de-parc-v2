<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use App\Enums\FamilleListe;
use App\Models\Client;
use App\Models\ElementReseau;
use App\Models\ElementTelecom;
use App\Models\Imprimante;
use App\Models\Poste;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation d'une demande d'intervention (legacy `clt_tache.php`,
 * fonction JS `CheckForm()`).
 *
 * Le legacy ne contrôlait que deux choses, et uniquement côté JavaScript :
 *  - la date de demande, obligatoire et au format jj/mm/aaaa
 *    (`CheckDate(frm.date_demande, 'Date de demande', true)`) ;
 *  - l'élément du parc, obligatoire dès que le type de matériel correspondant
 *    est coché (« Merci de choisir un poste », « … une imprimante », etc.).
 *
 * Rien d'autre n'est durci : en particulier le titre reste facultatif, comme
 * côté legacy (556 demandes sur 46021 en sont dépourvues dans les données
 * réelles) — le rendre obligatoire serait un changement fonctionnel, pas une
 * migration.
 *
 * Les quatre FK exclusives du legacy sont devenues une relation polymorphique :
 * le couple `elementable_type`/`elementable_id` traduit exactement la règle des
 * boutons radio, `elementable_id` étant exigé dès qu'un type est choisi.
 *
 * Contrôle d'appartenance ajouté (le legacy ne revérifiait rien côté serveur,
 * cf. les IDOR relevées dans l'analyse métier) : l'élément visé, le service et
 * l'état doivent réellement appartenir au client de la route / à la bonne
 * famille de `listes`.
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
        $clientId = $client instanceof Client ? $client->id : 0;

        $type = $this->input('elementable_type');
        $table = \is_string($type) ? (self::ELEMENTS[$type] ?? null) : null;

        return [
            // `numero_ticket_client` n'est pas accepté depuis le formulaire : le
            // legacy le calcule lui-même (MAX+1 sur les demandes du client) et
            // l'affiche en lecture seule. Le contrôleur fait de même.
            'titre' => ['nullable', 'string', 'max:205'],

            'elementable_type' => ['nullable', Rule::in(array_keys(self::ELEMENTS))],
            'elementable_id' => [
                'nullable',
                'required_with:elementable_type',
                'integer',
                // La table cible dépend du type choisi ; sans type valide, la
                // règle d'appartenance ne s'applique pas (`elementable_type`
                // est alors déjà rejeté par la règle ci-dessus).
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
                Rule::exists('listes', 'id')->where('famille', FamilleListe::EtatTache->value),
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
        return [
            'elementable_id.required_with' => 'Merci de choisir le matériel concerné.',
        ];
    }
}
