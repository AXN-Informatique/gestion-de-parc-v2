<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use App\Enums\FamilleListe;
use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation d'une fiche poste (legacy `clt_poste_frm.php`).
 *
 * Contrôle unique du legacy, côté JavaScript seulement : nom du poste obligatoire
 * (`CheckForm()`). Les astérisques affichés à l'écran sur le modèle, le site, le
 * service, le n° de série, etc. ne correspondaient à aucun contrôle serveur : ils
 * signalaient les champs pris en compte par l'indicateur de complétude, pas des
 * champs bloquants. Rien n'est durci ici — une fiche incomplète reste un état
 * normal et enregistrable du parc.
 *
 * Le client de rattachement est imposé par la route imbriquée ; le site et le
 * service, eux, doivent appartenir à ce client (même contrôle que
 * `UtilisateurRequest::service_id`).
 */
class PosteRequest extends FormRequest
{
    public function rules(): array
    {
        $client = $this->route('client');
        $clientId = $client instanceof Client ? $client->id : 0;

        return [
            'site_id' => [
                'nullable',
                'integer',
                Rule::exists('sites', 'id')->where('client_id', $clientId),
            ],
            'service_id' => [
                'nullable',
                'integer',
                Rule::exists('services', 'id')->where('client_id', $clientId),
            ],

            'nom' => ['required', 'string', 'max:50'],

            'modele_poste_id' => ['nullable', 'integer', Rule::exists('modeles_postes', 'id')],
            'numero_serie' => ['nullable', 'string', 'max:100'],
            'date_achat' => ['nullable', 'date'],
            'duree_garantie_mois' => ['nullable', 'integer', 'min:0'],

            'processeur_id' => ['nullable', 'integer', Rule::exists('processeurs', 'id')],
            'frequence_processeur' => ['nullable', 'string', 'max:20'],
            'capacite_disque_dur_go' => ['nullable', 'integer', 'min:0'],
            'capacite_memoire_mo' => ['nullable', 'integer', 'min:0'],
            'type_memoire_id' => [
                'nullable',
                'integer',
                Rule::exists('listes', 'id')->where('famille', FamilleListe::TypeMemoire->value),
            ],
            'nombre_emplacements_memoire' => ['nullable', 'integer', 'min:0'],
            'nombre_emplacements_libres' => ['nullable', 'integer', 'min:0'],

            'os_id' => [
                'nullable',
                'integer',
                Rule::exists('listes', 'id')->where('famille', FamilleListe::Os->value),
            ],
            'numero_serie_os' => ['nullable', 'string', 'max:100'],

            'notes' => ['nullable', 'string', 'max:65535'],
            'mot_de_passe_bios' => ['nullable', 'string', 'max:65535'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Une liste déroulante laissée sur « — » poste une chaîne vide : elle vaut
        // « non renseigné », pas 0.
        $this->merge([
            'site_id' => $this->filled('site_id') ? $this->input('site_id') : null,
            'service_id' => $this->filled('service_id') ? $this->input('service_id') : null,
            'modele_poste_id' => $this->filled('modele_poste_id') ? $this->input('modele_poste_id') : null,
            'processeur_id' => $this->filled('processeur_id') ? $this->input('processeur_id') : null,
            'type_memoire_id' => $this->filled('type_memoire_id') ? $this->input('type_memoire_id') : null,
            'os_id' => $this->filled('os_id') ? $this->input('os_id') : null,
        ]);
    }

    public function attributes(): array
    {
        return [
            'site_id' => '« site »',
            'service_id' => '« service »',
            'nom' => '« nom du poste »',
            'modele_poste_id' => '« modèle »',
            'numero_serie' => '« n° de série »',
            'date_achat' => '« date d’achat »',
            'duree_garantie_mois' => '« durée de garantie »',
            'processeur_id' => '« processeur »',
            'frequence_processeur' => '« fréquence du processeur »',
            'capacite_disque_dur_go' => '« disque dur »',
            'capacite_memoire_mo' => '« mémoire »',
            'type_memoire_id' => '« type de mémoire »',
            'nombre_emplacements_memoire' => '« emplacements mémoire »',
            'nombre_emplacements_libres' => '« emplacements libres »',
            'os_id' => '« système d’exploitation »',
            'numero_serie_os' => '« n° de série de l’OS »',
            'notes' => '« détails / chronologie »',
            'mot_de_passe_bios' => '« mot de passe BIOS »',
        ];
    }
}
