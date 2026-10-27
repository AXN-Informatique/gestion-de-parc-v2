<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Critère de l'export mensuel détaillé des contrats de maintenance (legacy
 * `suivi_cm_csv.php`).
 *
 * Un seul critère : le mois. Le legacy lisait `$_GET['mois']` au format
 * `mm/aaaa` sans le valider — un paramètre vide ou mal formé produisait
 * silencieusement un fichier faux (les erreurs PHP étant masquées globalement).
 * Ici le mois est obligatoire et doit respecter le format `AAAA-MM`, celui que
 * produit `<input type="month">`.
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
     * Le jour et l'heure sont posés explicitement : `createFromFormat('Y-m', …)`
     * complète avec la date courante, ce qui déborde sur le mois suivant quand
     * le jour du jour n'existe pas dans le mois demandé (un 31 pour février).
     */
    public function mois(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat(
            'Y-m-d H:i:s',
            $this->string('mois')->toString().'-01 00:00:00',
        );
    }
}
