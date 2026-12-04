<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Critère de l'export mensuel détaillé des contrats de maintenance (legacy
 * `suivi_cm_csv.php`).
 *
 * Un seul critère : le mois. Le legacy lisait `$_GET['mois']` (`mm/aaaa`) sans validation, d'où des fichiers faux.
 * Ici obligatoire, au format `AAAA-MM` (`<input type="month">`).
 */
class ExportMensuelContratsMaintenanceRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'mois' => ['required', 'date_format:Y-m'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'mois' => 'mois',
        ];
    }

    /**
     * Mois demandé, ramené à son premier jour.
     *
     * Jour et heure posés explicitement : `createFromFormat('Y-m', …)` prend la date courante,
     * ce qui déborde sur le mois suivant (un 31 pour février).
     */
    public function mois(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat(
            'Y-m-d H:i:s',
            $this->string('mois')->toString().'-01 00:00:00',
        );
    }
}
