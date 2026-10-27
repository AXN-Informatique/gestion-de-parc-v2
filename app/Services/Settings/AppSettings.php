<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Http\Requests\Admin\Parameters\AppSettingsRequest;
use Axn\LaravelGlide\Facades\Glide;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Propaganistas\LaravelPhone\PhoneNumber;
use TiMacDonald\CachedValuestore\CachedValuestore;

class AppSettings extends CachedValuestore
{
    /**
     * Champs simples : copiés tels quels depuis la requête s'ils y sont présents.
     *
     * Ajouter un champ ici suffit à ce qu'il soit pris en compte. Ne pas y mettre
     * un champ traité spécifiquement plus bas (téléphones, logo).
     */
    private const array SIMPLE_FIELDS = [
        // Coordonnées
        'adresse',
        'adresse_complement',
        'code_postal',
        'ville',
        'latitude',
        'longitude',
        'zoom_carte',
        // Email
        'email',
        // Réseaux sociaux
        'website',
        'linkedin',
        'facebook',
        'instagram',
        'twitter',
        'youtube',
        // Informations société
        'forme_juridique',
        'raison_sociale',
        'raison_sociale_complement',
        'siret',
        'code_ape',
        'numero_tva_intracommunautaire',
        // Interface d'administration
        'admin_title',
        // Gestion de parc — ex-table `parametres` du legacy gestion-de-parc
        // (code `message_mail_envoi_fiche_intervention`, lu par clt_tache_mail.php:184)
        'message_mail_envoi_fiche_intervention',
    ];

    /**
     * Champs téléphone formatés en deux versions (national + E164).
     */
    private const array PHONE_FIELDS = [
        'telephone',
        'telephone_2',
    ];

    public function updateWithRequest(AppSettingsRequest $request): void
    {
        // Ne traiter que les champs présents dans la requête : sauvegarder un onglet
        // ne doit jamais effacer les champs des autres onglets
        $dataToUpdate = [];

        foreach (self::SIMPLE_FIELDS as $field) {
            if ($request->has($field)) {
                $dataToUpdate[$field] = $request->input($field);
            }
        }

        foreach (self::PHONE_FIELDS as $field) {
            if ($request->has($field)) {
                $dataToUpdate += $this->formatPhoneField($field, $request);
            }
        }

        if ($request->has('admin_logo')) {
            $dataToUpdate['admin_logo'] = $this->handleLogoUpload('admin_logo', $request);
        }

        $this->put($dataToUpdate);

        foreach ($dataToUpdate as $key => $value) {
            if ($value === null || $value === '') {
                $this->forget($key);
            }
        }
    }

    /**
     * @return array{string: ?string, string: ?string}
     */
    private function formatPhoneField(string $field, AppSettingsRequest $request): array
    {
        if (! $request->filled($field)) {
            return [$field => null, $field.'_E164' => null];
        }

        $phoneNumber = new PhoneNumber($request->input($field), 'FR');

        return [
            $field => $phoneNumber->formatNational(),
            $field.'_E164' => $phoneNumber->formatE164(),
        ];
    }

    private function handleLogoUpload(string $key, AppSettingsRequest $request): ?string
    {
        $filename = $this->get($key);

        if ($request->boolean($key.'.deleted')) {
            $this->deleteExistingLogo($filename);

            return null;
        }

        $tmpName = $request->input($key.'.tmpName');

        if (\is_string($tmpName) && $tmpName !== '') {
            $uploadedFile = TemporaryUploadedFile::createFromLivewire($tmpName);

            $this->deleteExistingLogo($filename);

            $filename = $uploadedFile->store('/', 'images');

            $uploadedFile->delete();
        }

        return $filename;
    }

    private function deleteExistingLogo(?string $filename): void
    {
        if ($filename) {
            Storage::disk('images')->delete($filename);
            Glide::server('images')->deleteCache($filename);
        }
    }
}
