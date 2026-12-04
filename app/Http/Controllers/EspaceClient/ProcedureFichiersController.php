<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Http\Controllers\EspaceClient\Concerns\PortailClient;
use App\Models\Procedure;
use App\Services\FichiersJoints;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fichiers joints d'une procédure, côté portail client (remplace `procedure_fichier_telechargement.php`).
 * **Téléchargement seul** : le legacy réserve dépôt et suppression au profil AXN (`$ReadOnly == ""` dans `procedure.php`) ; la faille de `procedure_fichier_pop.php` (aucun contrôle serveur) n'est pas reprise.
 * Accès strict de `procedure_fichier_telechargement.php` : *(procédure du client connecté ET `visible_client = 1`) OU profil AXN*, porté par `view` sur la procédure parente (ProcedurePolicy), qui l'applique aussi à la fiche (bug legacy corrigé).
 * `{media}` est résolu via la procédure (scopeBindings), puis la collection est revérifiée.
 */
class ProcedureFichiersController
{
    use PortailClient;

    public function __construct(private readonly FichiersJoints $fichiersJoints) {}

    public function download(Procedure $procedure, Media $media, Request $request): StreamedResponse
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('view', $procedure);

        $this->fichiersJoints->verifierAppartenance($procedure, $media);

        return $media->toResponse($request);
    }
}
