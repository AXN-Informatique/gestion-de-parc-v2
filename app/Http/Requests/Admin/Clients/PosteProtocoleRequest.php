<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use App\Enums\FamilleListe;
use App\Models\Poste;
use App\Models\PosteProtocole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation d'une configuration réseau de poste
 * (legacy `clt_poste_protocole_frm.php`).
 *
 * L'adresse IP était saisie en quatre octets séparés puis concaténée sans aucun
 * contrôle côté legacy : elle est ici validée comme une adresse IP, sur un champ
 * unique. En DHCP, le legacy réinjectait littéralement `adresse_ip` dans le SQL
 * (« garder la valeur actuelle » en UPDATE, erreur SQL en INSERT) : ce bug n'est
 * pas reproduit, l'adresse est simplement vidée.
 */
class PosteProtocoleRequest extends FormRequest
{
    public function rules(): array
    {
        $poste = $this->route('poste');
        $protocole = $this->route('protocole');

        return [
            'protocole_id' => [
                'required',
                'integer',
                Rule::exists('listes', 'id')->where('famille', FamilleListe::Protocole->value),
                // Reprend l'unicité de l'ancienne clé composite : un poste ne peut
                // pas porter deux configurations pour le même protocole.
                Rule::unique('postes_protocoles', 'protocole_id')
                    ->where('poste_id', $poste instanceof Poste ? $poste->id : 0)
                    ->ignore($protocole instanceof PosteProtocole ? $protocole : null),
            ],
            'adresse_ip' => ['nullable', 'ipv4'],
            'dhcp' => ['sometimes', 'boolean'],
            'nom_ordinateur' => ['nullable', 'string', 'max:50'],
            'domaine' => ['nullable', 'string', 'max:50'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $dhcp = $this->boolean('dhcp');

        $this->merge([
            'dhcp' => $dhcp,
            'adresse_ip' => $dhcp ? null : $this->input('adresse_ip'),
        ]);
    }

    public function messages(): array
    {
        return [
            'protocole_id.unique' => 'Ce protocole est déjà configuré sur ce poste.',
        ];
    }

    public function attributes(): array
    {
        return [
            'protocole_id' => '« protocole »',
            'adresse_ip' => '« adresse IP »',
            'dhcp' => '« DHCP »',
            'nom_ordinateur' => '« nom d’ordinateur »',
            'domaine' => '« domaine »',
        ];
    }
}
