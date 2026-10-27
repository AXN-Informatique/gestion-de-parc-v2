<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fichiers joints d'un compte-rendu d'intervention, côté portail client —
 * **téléchargement uniquement** (legacy
 * `clt_tache_fichier_telechargement.php`, qui remontait jusqu'au client
 * propriétaire en passant par l'intervention puis la demande).
 *
 * Pas de dépôt, de renommage ni de suppression : le compte-rendu est un document
 * produit par AXN, que le client consulte (InterventionPolicy répond `false` à
 * `create` et `update` pour un `Client`). Seuls les fichiers de la *demande*
 * sont déposables par le client, dans l'autre contrôleur.
 *
 * `{intervention}` est résolue à travers la demande et `{media}` à travers
 * l'intervention (scopeBindings), puis l'appartenance à la collection est
 * revérifiée — un id étranger donne un 404, pas le fichier d'un autre client.
 */
class InterventionFichiersController
{
    public function download(
        DemandeIntervention $demande,
        Intervention $intervention,
        Media $media,
        Request $request,
    ): StreamedResponse {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('view', $intervention);

        $this->assertFichierDeLIntervention($intervention, $media);

        return $media->toResponse($request);
    }

    /**
     * Client authentifié sur le garde `client` (cf. le docblock de
     * DemandesInterventionsController).
     */
    private function clientConnecte(): Client
    {
        $client = Auth::guard('client')->user();

        abort_unless($client instanceof Client, 403);

        return $client;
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
