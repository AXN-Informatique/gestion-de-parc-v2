<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Requests\Admin\Clients\InterventionFichierRequest;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fichiers joints d'un compte-rendu d'intervention — remplace la popup legacy
 * `clt_tache_fichier_pop.php` (contexte `fichier_attache_a=intervention`), le
 * `mode=supprimer_fichier` de `clt_tache.php` et
 * `clt_tache_fichier_telechargement.php`.
 *
 * Même patron et mêmes correctifs de sécurité que
 * DemandeInterventionFichiersController, à un niveau d'imbrication de plus :
 * `{intervention}` est résolue à travers la demande, elle-même résolue à travers
 * le client, et `{media}` à travers l'intervention.
 *
 * Les deux contrôleurs restent distincts plutôt que mutualisés : ils opèrent sur
 * deux modèles, deux collections et deux disques différents, et chacun redirige
 * vers sa propre fiche.
 */
class InterventionFichiersController
{
    public function store(
        Client $client,
        DemandeIntervention $demande,
        Intervention $intervention,
        InterventionFichierRequest $request,
    ): RedirectResponse {
        Gate::authorize('update', $intervention);

        $intervention
            ->addMedia($request->file('fichier'))
            ->withCustomProperties([
                'titre' => $request->validated('titre'),
                'date_revision' => null,
            ])
            ->toMediaCollection(Intervention::COLLECTION_FICHIERS_JOINTS);

        notify()->success('Le fichier a été ajouté.');

        return redirect()->route('admin.clients.demandes-interventions.interventions.edit', [$client, $demande, $intervention]);
    }

    /**
     * Renomme le document et/ou remplace son fichier : un remplacement crée un
     * nouveau media avant de retirer l'ancien, la media library ne sachant pas
     * substituer le binaire d'un media existant.
     */
    public function update(
        Client $client,
        DemandeIntervention $demande,
        Intervention $intervention,
        Media $media,
        InterventionFichierRequest $request,
    ): RedirectResponse {
        Gate::authorize('update', $intervention);

        $this->assertFichierDeLIntervention($intervention, $media);

        $titre = $request->validated('titre');

        if ($request->hasFile('fichier')) {
            $intervention
                ->addMedia($request->file('fichier'))
                ->withCustomProperties([
                    'titre' => $titre,
                    'date_revision' => now()->toDateString(),
                ])
                ->toMediaCollection(Intervention::COLLECTION_FICHIERS_JOINTS);

            $media->delete();
        } else {
            $media->setCustomProperty('titre', $titre);
            $media->save();
        }

        notify()->success('Le fichier a été modifié.');

        return redirect()->route('admin.clients.demandes-interventions.interventions.edit', [$client, $demande, $intervention]);
    }

    public function destroy(
        Client $client,
        DemandeIntervention $demande,
        Intervention $intervention,
        Media $media,
    ): RedirectResponse {
        Gate::authorize('update', $intervention);

        $this->assertFichierDeLIntervention($intervention, $media);

        $media->delete();

        notify()->success('Le fichier a été supprimé.');

        return redirect()->route('admin.clients.demandes-interventions.interventions.edit', [$client, $demande, $intervention]);
    }

    /**
     * Téléchargement forcé du document (legacy
     * `clt_tache_fichier_telechargement.php`, qui remontait jusqu'au client
     * propriétaire en passant par l'intervention puis la demande).
     */
    public function download(
        Client $client,
        DemandeIntervention $demande,
        Intervention $intervention,
        Media $media,
        Request $request,
    ): StreamedResponse {
        Gate::authorize('update', $intervention);

        $this->assertFichierDeLIntervention($intervention, $media);

        return $media->toResponse($request);
    }

    /**
     * Revérifie que le media visé est bien un fichier joint de ce compte-rendu.
     */
    private function assertFichierDeLIntervention(Intervention $intervention, Media $media): void
    {
        abort_unless(
            $media->model_type === $intervention->getMorphClass()
                && (int) $media->model_id === (int) $intervention->getKey()
                && $media->collection_name === Intervention::COLLECTION_FICHIERS_JOINTS,
            404
        );
    }
}
