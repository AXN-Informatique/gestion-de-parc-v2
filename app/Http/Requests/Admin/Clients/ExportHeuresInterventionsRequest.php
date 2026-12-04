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
 * Le legacy ne validait rien (`id_cm_fk` concaténé dans le SQL). Ici le contrat doit appartenir au client de la route (IDOR) et les dates sont de vraies dates.
 * `hors-contrat` reprend l'option « Hors CM » du legacy : l'absence de contrat sur le compte-rendu, pas un contrat.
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
