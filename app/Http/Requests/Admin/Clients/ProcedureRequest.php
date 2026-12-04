<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation d'une procédure documentaire (legacy `procedure.php`).
 *
 * Le legacy n'avait qu'un contrôle JS (`CheckForm()`) : le titre obligatoire, repris côté serveur.
 * `date_creation` n'est jamais acceptée du formulaire (fixée par le contrôleur à l'insertion) ; `date_revision` est remise au jour courant à chaque modification (`NOW()` legacy), la règle ne refuse qu'une valeur non-date.
 * Le client vient de la route imbriquée, jamais du formulaire.
 */
class ProcedureRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'titre' => ['required', 'string', 'max:250'],
            'description' => ['nullable', 'string', 'max:65535'],
            'visible_client' => ['sometimes', 'boolean'],
            'date_revision' => ['nullable', 'date'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            // Case à cocher absente du POST → false, comportement HTML standard
            // déjà celui du legacy (`visible_client` forcé à '0' si absent).
            'visible_client' => $this->boolean('visible_client'),
            'date_revision' => $this->filled('date_revision') ? $this->input('date_revision') : null,
        ]);
    }

    public function attributes(): array
    {
        return [
            'titre' => '« titre »',
            'description' => '« description »',
            'visible_client' => '« visible par le client »',
            'date_revision' => '« date de révision »',
        ];
    }
}
