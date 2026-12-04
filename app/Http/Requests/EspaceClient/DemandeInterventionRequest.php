<?php

declare(strict_types=1);

namespace App\Http\Requests\EspaceClient;

use App\Http\Requests\Admin\Clients\DemandeInterventionRequest as DemandeInterventionRequestAdmin;
use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Validation d'une demande saisie depuis le portail client.
 * Sous-ensemble strict de App\Http\Requests\Admin\Clients\DemandeInterventionRequest : les champs AXN ou du workflow sont **absents** (pas seulement `disabled`, que le legacy utilisait et qu'un POST forgé contourne), donc jamais enregistrés :
 *  - `etat_id` (AXN seul, legacy `$LogProfil == "ADM"`), `demandeur_axn` (interne AXN) ;
 *  - `numero_ticket_client` : calculé côté serveur (MAX+1 par client) ;
 *  - `validee_par_administrateur` : n'évolue que par `valider()` / `refuser()` et la validation implicite à la création.
 * Le client vient du garde `client` et borne les listes de saisie : un id d'un autre client est rejeté par les règles `exists`.
 */
class DemandeInterventionRequest extends FormRequest
{
    /**
     * Niveaux de problème du legacy (`clt_tache.php`), repris tels quels par le formulaire AXN.
     *
     * @var list<string>
     */
    public const NIVEAUX_PROBLEME = ['Mineur', 'Majeur', 'Bloquant', 'Préventif'];

    public function rules(): array
    {
        $client = Auth::guard('client')->user();
        $clientId = $client instanceof Client ? $client->id : 0;

        $type = $this->input('elementable_type');

        // Types d'éléments et tables d'appartenance identiques au formulaire AXN : une seule liste de référence.
        $table = \is_string($type) ? (DemandeInterventionRequestAdmin::ELEMENTS[$type] ?? null) : null;

        return [
            'titre' => ['nullable', 'string', 'max:205'],

            'elementable_type' => ['nullable', Rule::in(array_keys(DemandeInterventionRequestAdmin::ELEMENTS))],
            'elementable_id' => [
                'nullable',
                'required_with:elementable_type',
                'integer',
                // Table cible selon le type choisi ; sans type valide, pas de règle d'appartenance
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

            // Legacy `probleme` : niveau de criticité (Mineur / Majeur / Bloquant / Préventif), varchar(50) à défaut vide.
            // Liste contrainte ici (le formulaire AXN ne contrôle que la longueur) : côté client, la saisie vient de la liste, sans variante historique à préserver.
            'objet' => ['nullable', Rule::in(self::NIVEAUX_PROBLEME)],

            'description' => ['nullable', 'string', 'max:65535'],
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
            'objet' => $this->filled('objet') ? $this->input('objet') : null,
        ]);
    }

    /**
     * La colonne `objet` est `NOT NULL DEFAULT ''` : un niveau de problème non
     * renseigné vaut chaîne vide en base, pas NULL.
     *
     * @return array<string, mixed>
     */
    public function donneesValidees(): array
    {
        $donnees = $this->validated();

        $donnees['objet'] = (string) ($donnees['objet'] ?? '');

        return $donnees;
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
        ];
    }

    public function messages(): array
    {
        return [
            'elementable_id.required_with' => 'Merci de choisir le matériel concerné.',
        ];
    }
}
