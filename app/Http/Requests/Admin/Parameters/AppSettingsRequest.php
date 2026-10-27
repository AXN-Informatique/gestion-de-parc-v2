<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Parameters;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator as ValidatorFactory;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class AppSettingsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'adresse' => [
                'nullable',
            ],
            'adresse_complement' => [
                'nullable',
            ],
            'code_postal' => [
                'nullable',
            ],
            'ville' => [
                'nullable',
            ],
            'latitude' => [
                'nullable',
                'required_with:longitude',
            ],
            'longitude' => [
                'nullable',
                'required_with:latitude',
            ],
            'zoom_carte' => [
                'nullable',
            ],
            'telephone' => [
                'nullable', 'phone:FR',
            ],
            'telephone_2' => [
                'nullable', 'phone:FR',
            ],
            'email' => [
                'nullable', 'email',
            ],
            'website' => [
                'nullable',
                'bail',
                'url',
                'active_url',
            ],
            'linkedin' => [
                'nullable',
                'bail',
                'url',
                'active_url',
            ],
            'facebook' => [
                'nullable',
                'bail',
                'url',
                'active_url',
            ],
            'instagram' => [
                'nullable',
                'bail',
                'url',
                'active_url',
            ],
            'twitter' => [
                'nullable',
                'bail',
                'url',
                'active_url',
            ],
            'youtube' => [
                'nullable',
                'bail',
                'url',
                'active_url',
            ],
            'forme_juridique' => [
                'nullable',
            ],
            'raison_sociale' => [
                'nullable',
            ],
            'raison_sociale_complement' => [
                'nullable',
            ],
            'siret' => [
                'nullable',
            ],
            'code_ape' => [
                'nullable',
            ],
            'numero_tva_intracommunautaire' => [
                'nullable',
            ],
            'admin_title' => [
                'nullable',
            ],
            // Gestion de parc : message du mail d'envoi de la fiche d'intervention
            // (ex-`parametres.valeur` du legacy, texte multiligne libre)
            'message_mail_envoi_fiche_intervention' => [
                'nullable',
                'string',
                'max:65535',
            ],
            'admin_logo' => ['nullable', 'array'],
            'admin_logo.tmpName' => ['nullable', 'string'],
            'admin_logo.deleted' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $tmpName = $this->input('admin_logo.tmpName');

            if (! \is_string($tmpName) || $tmpName === '') {
                return;
            }

            $file = TemporaryUploadedFile::createFromLivewire($tmpName);

            $check = ValidatorFactory::make(['admin_logo' => $file], [
                'admin_logo' => [
                    'file',
                    'image',
                    'mimes:png,jpg,jpeg,webp,svg',
                    'max:2048',
                    'dimensions:max_width=1200,max_height=400',
                ],
            ], [], ['admin_logo' => '« Logo »']);

            foreach ($check->errors()->all() as $message) {
                $validator->errors()->add('admin_logo', $message);
            }
        });
    }

    public function attributes(): array
    {
        return [
            'adresse' => '« Adresse »',
            'adresse_complement' => '« Complément »',
            'code_postal' => '« Code postal »',
            'ville' => '« Ville »',
            'latitude' => '« Latitude »',
            'longitude' => '« Longitude »',
            'zoom_carte' => '« Zoom carte »',
            'telephone' => '« Téléphone »',
            'telephone_2' => '« Téléphone 2 »',
            'email' => '« E-mail »',

            'website' => '« Site web »',
            'linkedin' => '« LinkedIn »',
            'facebook' => '« Facebook »',
            'instagram' => '« Instagram »',
            'twitter' => '« Twitter »',
            'youtube' => '« Chaine YouTube »',

            'forme_juridique' => '« Forme juridique »',
            'raison_sociale' => '« Raison sociale »',
            'raison_sociale_complement' => '« Complément raison sociale »',
            'siret' => '« Siret »',
            'code_ape' => '« Code APE »',
            'numero_tva_intracommunautaire' => '« Numéro de TVA intracommunautaire »',

            'message_mail_envoi_fiche_intervention' => '« Message du mail d’envoi de la fiche d’intervention »',

            'admin_title' => '« Titre »',
            'admin_logo' => '« Logo »',
        ];
    }

    public function messages(): array
    {
        return [
            'telephone.phone' => 'Le numéro de téléphone 1 n’est pas valide',
            'telephone_2.phone' => 'Le numéro de téléphone 2 n’est pas valide',
        ];
    }
}
