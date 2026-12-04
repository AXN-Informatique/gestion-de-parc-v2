<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Models\Client;
use App\Models\Procedure;
use App\Services\FichiersJoints;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Téléchargement des fichiers joints d'une procédure documentaire (legacy
 * `procedure_fichier_telechargement.php`). Ajout, modification et suppression se font
 * dans la modale ModificationProcedureModal.
 *
 * Les fichiers sont des media Spatie de la procédure : pas de policy dédiée, chaque
 * action repasse par `update` sur la procédure. Failles legacy fermées : aucun contrôle
 * de rôle ni d'appartenance (`procedure_fichier_pop.php`, `mode=supprimer_fichier`), nom
 * physique reconstruit à la main. Ici `{procedure}` et `{media}` sont résolus en cascade
 * (scopeBindings), la collection est revérifiée, le stockage est délégué à la media library.
 */
class ProcedureFichiersController
{
    public function __construct(private readonly FichiersJoints $fichiersJoints) {}

    public function download(Client $client, Procedure $procedure, Media $media, Request $request): StreamedResponse
    {
        Gate::authorize('update', $procedure);

        $this->fichiersJoints->verifierAppartenance($procedure, $media);

        return $media->toResponse($request);
    }
}
