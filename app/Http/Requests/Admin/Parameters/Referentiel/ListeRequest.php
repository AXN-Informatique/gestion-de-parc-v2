<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Parameters\Referentiel;

use App\Enums\FamilleListe;
use App\Models\Liste;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation d'un élément de liste (legacy `liste.php` / `liste_frm_pop.php`).
 *
 * Le legacy n'avait AUCUNE validation serveur (RT-3) : seul un `CheckForm()`
 * JavaScript contrôlait `famille` et `libelle`, contournable par un POST direct
 * — dans ce cas rien n'était enregistré et aucune erreur n'était affichée (RT-2).
 * Les règles ci-dessous reprennent exactement les champs obligatoires du legacy,
 * sans en ajouter (D40).
 */
class ListeRequest extends FormRequest
{
    public function rules(): array
    {
        $liste = $this->route('liste');

        return [
            // Le legacy interdisait de créer une famille : seules celles déjà
            // présentes étaient proposées (R00-1). L'enum joue ce rôle.
            'famille' => array_filter([
                // En modification, le champ peut être absent lorsque la famille
                // n'est pas modifiable (D9) : « sometimes » évite alors l'erreur.
                $liste instanceof Liste ? 'sometimes' : null,
                'required',
                Rule::enum(FamilleListe::class),
            ]),
            'code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('listes', 'code')
                    ->where('famille', $this->input('famille', $liste?->famille?->value))
                    ->ignore($liste),
            ],
            'libelle' => [
                'required',
                'string',
                'max:255',
            ],
            // Le JS legacy forçait 0 quand le champ était vide (liste.php:173-176).
            'ordre' => [
                'nullable',
                'integer',
                'min:0',
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'ordre' => $this->filled('ordre') ? $this->input('ordre') : 0,
        ]);
    }

    public function attributes(): array
    {
        return [
            'famille' => '« famille »',
            'code' => '« code »',
            'libelle' => '« libellé »',
            'ordre' => '« ordre »',
        ];
    }
}
