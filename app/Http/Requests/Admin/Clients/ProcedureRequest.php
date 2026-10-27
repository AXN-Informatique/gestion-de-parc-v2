<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation d'une procédure documentaire (legacy `procedure.php`).
 *
 * Le legacy n'avait qu'un seul contrôle, côté JS (`CheckForm()`) : le titre
 * obligatoire. Il est repris ici côté serveur, sans en inventer d'autres.
 *
 * `date_creation` n'est jamais acceptée depuis le formulaire : le contrôleur la
 * fixe au jour de l'insertion, comme le legacy (et comme ClientRequest en
 * Phase 2). `date_revision` obéit à la même logique — le contrôleur la remet au
 * jour courant à chaque modification, comme le legacy (`NOW()`), et le
 * formulaire l'affiche en lecture seule ; la règle ci-dessous ne sert qu'à
 * refuser une valeur non-date si le champ venait à être ouvert à la saisie.
 *
 * Le client de rattachement n'est jamais accepté depuis le formulaire : il est
 * imposé par la route imbriquée, comme le legacy le forçait depuis la session.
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
