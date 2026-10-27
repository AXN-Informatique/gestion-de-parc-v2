<?php

declare(strict_types=1);

namespace App\Http\Requests\EspaceClient;

use App\Http\Requests\Admin\Clients\DemandeInterventionRequest as DemandeInterventionRequestAdmin;
use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Validation d'une demande d'intervention saisie depuis le portail client.
 *
 * Sous-ensemble strict de App\Http\Requests\Admin\Clients\DemandeInterventionRequest :
 * les champs pilotés par AXN ou par le workflow de validation sont **absents**,
 * et pas seulement désactivés à l'affichage. Le legacy s'appuyait sur l'astuce
 * inverse (listes déroulantes rendues `disabled` et requêtes de peuplement
 * restreintes), ce qui ne résistait pas à un POST forgé. Ici, un champ non
 * déclaré n'est jamais validé, donc jamais enregistré, quoi qu'il soit soumis :
 *
 *  - `etat_id` : piloté par AXN seul (legacy : `$LogProfil == "ADM"`) ;
 *  - `demandeur_axn` : champ de saisie interne AXN ;
 *  - `numero_ticket_client` : calculé côté serveur (MAX+1 par client), comme
 *    côté AXN et comme le legacy ;
 *  - `validee_par_administrateur` : ni saisi ni reposté, il n'évolue que par les
 *    deux actions dédiées `valider()` / `refuser()` du contrôleur, et par la
 *    règle de validation implicite appliquée à la création.
 *
 * Le client de rattachement n'est pas non plus un champ : il vient du garde
 * `client`, et c'est lui qui borne les listes de saisie (élément du parc,
 * service) — un id appartenant à un autre client est rejeté par les règles
 * `exists` ci-dessous, pas seulement absent de la liste déroulante.
 */
class DemandeInterventionRequest extends FormRequest
{
    /**
     * Niveaux de problème proposés par le legacy (`clt_tache.php`), repris tels
     * quels par le formulaire AXN.
     *
     * @var list<string>
     */
    public const NIVEAUX_PROBLEME = ['Mineur', 'Majeur', 'Bloquant', 'Préventif'];

    public function rules(): array
    {
        $client = Auth::guard('client')->user();
        $clientId = $client instanceof Client ? $client->id : 0;

        $type = $this->input('elementable_type');

        // Les quatre types d'éléments du parc et leur table d'appartenance sont
        // ceux du formulaire AXN : une seule liste de référence, pas deux à tenir
        // synchronisées.
        $table = \is_string($type) ? (DemandeInterventionRequestAdmin::ELEMENTS[$type] ?? null) : null;

        return [
            'titre' => ['nullable', 'string', 'max:205'],

            'elementable_type' => ['nullable', Rule::in(array_keys(DemandeInterventionRequestAdmin::ELEMENTS))],
            'elementable_id' => [
                'nullable',
                'required_with:elementable_type',
                'integer',
                // La table cible dépend du type choisi ; sans type valide, la
                // règle d'appartenance ne s'applique pas (`elementable_type` est
                // alors déjà rejeté par la règle ci-dessus).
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

            // Legacy `probleme` : niveau de criticité, vocabulaire fermé
            // (Mineur / Majeur / Bloquant / Préventif) stocké en varchar(50)
            // avec une valeur par défaut vide. La liste est contrainte ici,
            // contrairement au formulaire AXN qui n'en contrôle que la
            // longueur : côté client, la saisie ne vient que de la liste
            // déroulante, il n'y a pas de variante historique à préserver.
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
