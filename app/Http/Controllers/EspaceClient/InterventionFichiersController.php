<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Http\Controllers\EspaceClient\Concerns\PortailClient;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use App\Services\FichiersJoints;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fichiers joints d'un compte-rendu, côté portail : **téléchargement uniquement** (legacy `clt_tache_fichier_telechargement.php`).
 * Le compte-rendu est produit par AXN (InterventionPolicy répond `false` à `create`/`update` pour un `Client`) ; seuls les fichiers de la *demande* sont déposables, dans l'autre contrôleur.
 * `{intervention}` est résolue via la demande et `{media}` via l'intervention (scopeBindings), puis la collection est revérifiée : un id étranger donne un 404.
 */
class InterventionFichiersController
{
    use PortailClient;

    public function __construct(private readonly FichiersJoints $fichiersJoints) {}

    public function download(
        DemandeIntervention $demande,
        Intervention $intervention,
        Media $media,
        Request $request,
    ): StreamedResponse {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('view', $intervention);

        $this->fichiersJoints->verifierAppartenance($intervention, $media);

        return $media->toResponse($request);
    }
}
