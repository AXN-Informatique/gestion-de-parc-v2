<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Critères de l'export des heures d'intervention d'un client (legacy
 * `export_heures_client.php` → `export_heures_client.xls.php`).
 *
 * Le legacy ne validait rien : `id_cm_fk` partait tel quel dans la requête SQL
 * (concaténation directe) et les dates étaient converties sans contrôle. Ici le
 * contrat doit faire partie de ceux du client de la route — même contrôle IDOR
 * que sur les autres formulaires clients — et les dates sont de vraies dates.
 *
 * `hors-contrat` reprend l'option « Hors CM » du formulaire legacy : elle ne
 * désigne pas un contrat mais l'absence de contrat sur le compte-rendu.
 */
class ExportHeuresInterventionsRequest extends FormRequest
{
    public const HORS_CONTRAT = 'hors-contrat';

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $client = $this->route('client');

        $contratsDuClient = $client instanceof Client
            ? $client->contratsMaintenance()->pluck('id')->map(static fn ($id): string => (string) $id)->all()
            : [];

        return [
            'contrat_maintenance_id' => [
                'nullable',
                Rule::in([...$contratsDuClient, self::HORS_CONTRAT]),
            ],

            'date_demande_du' => ['nullable', 'date'],
            'date_demande_au' => ['nullable', 'date', 'after_or_equal:date_demande_du'],

            'date_intervention_du' => ['nullable', 'date'],
            'date_intervention_au' => ['nullable', 'date', 'after_or_equal:date_intervention_du'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'contrat_maintenance_id' => 'contrat de maintenance',
            'date_demande_du' => 'date de demande « du »',
            'date_demande_au' => 'date de demande « au »',
            'date_intervention_du' => 'date d’intervention « du »',
            'date_intervention_au' => 'date d’intervention « au »',
        ];
    }
}
