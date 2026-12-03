<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use LogicException;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Fichiers joints titrés des demandes, comptes-rendus et procédures (collection
 * `COLLECTION_FICHIERS_JOINTS` de chaque modèle, propriétés `titre` et `date_revision`).
 *
 * Point unique pour l'ajout, le remplacement, le renommage et le contrôle d'appartenance,
 * partagé par les contrôleurs (back-office et portail) et les modales Livewire.
 */
final class FichiersJoints
{
    /**
     * Ajoute, remplace ou renomme un fichier joint et renvoie le media résultant.
     *
     * - nouveau fichier sans ancien : ajout, non révisé (`date_revision` vide, comme le legacy) ;
     * - nouveau fichier avec ancien : remplacement daté du jour. La media library ne substitue
     *   pas un binaire : le nouveau media est créé avant que l'ancien ne disparaisse ;
     * - sans nouveau fichier : renommage de l'ancien.
     */
    public function enregistrer(HasMedia&Model $modele, string $titre, ?UploadedFile $fichier, ?Media $ancien = null): Media
    {
        if (! $fichier instanceof UploadedFile) {
            if (! $ancien instanceof Media) {
                throw new LogicException('Un fichier joint sans fichier ne peut être qu’un renommage.');
            }

            $ancien->setCustomProperty('titre', $titre);
            $ancien->save();

            return $ancien;
        }

        $nouveau = $modele
            ->addMedia($fichier)
            ->withCustomProperties([
                'titre' => $titre,
                'date_revision' => $ancien instanceof Media ? now()->toDateString() : null,
            ])
            ->toMediaCollection($this->collection($modele));

        $ancien?->delete();

        return $nouveau;
    }

    /**
     * Le media est-il un fichier joint de ce modèle ? Le binding imbriqué des routes garantit déjà
     * le propriétaire ; la collection est revérifiée pour qu'une future collection du modèle ne
     * soit pas manipulable par ces écrans.
     */
    public function appartient(HasMedia&Model $modele, Media $media): bool
    {
        return $media->model_type === $modele->getMorphClass()
            && (int) $media->model_id === (int) $modele->getKey()
            && $media->collection_name === $this->collection($modele);
    }

    /**
     * Interrompt la requête en 404 si le media n'est pas un fichier joint de ce modèle.
     */
    public function verifierAppartenance(HasMedia&Model $modele, Media $media): void
    {
        abort_unless($this->appartient($modele, $media), 404);
    }

    /**
     * Fichier joint du modèle d'après son identifiant (modales Livewire), 404 sinon.
     */
    public function trouver(HasMedia&Model $modele, int $id): Media
    {
        $media = $modele->getMedia($this->collection($modele))->firstWhere('id', $id);

        abort_unless($media instanceof Media, 404);

        return $media;
    }

    private function collection(HasMedia&Model $modele): string
    {
        return \constant($modele::class.'::COLLECTION_FICHIERS_JOINTS');
    }
}
