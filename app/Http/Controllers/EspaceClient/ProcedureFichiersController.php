<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Models\Client;
use App\Models\Procedure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fichiers joints d'une procédure documentaire, côté portail client — remplace
 * `procedure_fichier_telechargement.php`.
 *
 * **Téléchargement seul.** Contrairement au contrôleur homologue du back-office
 * (Admin\Clients\ProcedureFichiersController), il n'y a ici ni `store`, ni
 * `update`, ni `destroy` : le legacy réservait le dépôt et la suppression d'un
 * fichier joint au profil AXN (`$ReadOnly == ""` dans `procedure.php`). La popup
 * `procedure_fichier_pop.php` échappait certes à ce contrôle (elle n'incluait que
 * `inc/haut_pop.php`, donc ni rôle ni appartenance vérifiés côté serveur), mais
 * c'est une faille du legacy, pas une fonctionnalité à reprendre.
 *
 * Le contrôle d'accès est celui, strict, que `procedure_fichier_telechargement.php`
 * appliquait déjà — le seul fichier cohérent du domaine legacy :
 * *(procédure du client connecté ET `visible_client = 1`) OU profil AXN*. Il est
 * porté par `view` sur la procédure parente (ProcedurePolicy), qui l'applique
 * aussi à la fiche elle-même : `procedure.php` s'en dispensait pour la fiche, ce
 * qui laissait un client ouvrir par URL une procédure non visible de son propre
 * compte. Bug corrigé, pas reproduit.
 *
 * `{media}` est par ailleurs résolu à travers la procédure (scopeBindings), puis
 * son appartenance à la collection est revérifiée — même patron qu'au Lot 1.
 */
class ProcedureFichiersController
{
    public function download(Procedure $procedure, Media $media, Request $request): StreamedResponse
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('view', $procedure);

        $this->assertFichierDeLaProcedure($procedure, $media);

        return $media->toResponse($request);
    }

    /**
     * Client authentifié sur le garde `client` (cf. le docblock de
     * ProceduresController).
     */
    private function clientConnecte(): Client
    {
        $client = Auth::guard('client')->user();

        abort_unless($client instanceof Client, 403);

        return $client;
    }

    /**
     * Revérifie que le media visé est bien un fichier joint de cette procédure.
     *
     * Le binding imbriqué garantit déjà que le media appartient à la procédure ;
     * ce contrôle y ajoute la collection, pour qu'une future collection sur le
     * même modèle ne devienne pas téléchargeable par cette route.
     */
    private function assertFichierDeLaProcedure(Procedure $procedure, Media $media): void
    {
        abort_unless(
            $media->model_type === $procedure->getMorphClass()
                && (int) $media->model_id === (int) $procedure->getKey()
                && $media->collection_name === Procedure::COLLECTION_FICHIERS_JOINTS,
            404
        );
    }
}
