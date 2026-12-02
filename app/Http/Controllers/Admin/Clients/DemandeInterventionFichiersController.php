<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Models\Client;
use App\Models\DemandeIntervention;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Téléchargement des fichiers joints d'une demande d'intervention. L'ajout, la
 * modification et la suppression se font dans l'espace « Suivi »
 * (App\Livewire\SuiviDemandeModal), qui applique les mêmes contrôles.
 *
 * Historique : remplace la popup legacy
 * `clt_tache_fichier_pop.php` (contexte `fichier_attache_a=demande`), le
 * `mode=supprimer_fichier` de `clt_tache.php` et
 * `clt_tache_fichier_telechargement.php`.
 *
 * Les fichiers ne sont pas une ressource métier autonome : ce sont des media
 * Spatie rattachés à la demande. Il n'y a donc pas de policy dédiée, chaque
 * action repasse par `update` sur la demande parente — même patron que les
 * fichiers de procédure en Phase 6.
 *
 * Les failles du legacy sur ce domaine sont fermées ici par construction :
 * - `clt_tache_fichier_pop.php` n'incluait que `inc/haut_pop.php` et échappait
 *   donc au contrôle de rôle : n'importe quel compte authentifié pouvait
 *   attacher un fichier à la demande d'un autre client ;
 * - la suppression ne vérifiait pas que le fichier appartenait bien à la demande
 *   visée, seul `id_fichier` était utilisé ;
 * - le nom physique était reconstruit à la main (`<id>.<extension>`).
 *
 * Ici, `{demande}` est résolue à travers le client et `{media}` à travers la
 * demande (scopeBindings), puis l'appartenance à la collection est revérifiée ;
 * le stockage physique est entièrement délégué à la media library.
 */
class DemandeInterventionFichiersController
{
    /**
     * Téléchargement forcé du document (legacy
     * `clt_tache_fichier_telechargement.php`, seul fichier du domaine à
     * appliquer un vrai contrôle d'accès : client propriétaire ou profil AXN).
     *
     * Tant que le guard `client` n'existe pas (Phase 9), seul le second cas est
     * applicable : la même habilitation que l'écran de la demande est exigée.
     */
    public function download(
        Client $client,
        DemandeIntervention $demande,
        Media $media,
        Request $request,
    ): StreamedResponse {
        Gate::authorize('update', $demande);

        $this->assertFichierDeLaDemande($demande, $media);

        return $media->toResponse($request);
    }

    /**
     * Revérifie que le media visé est bien un fichier joint de cette demande.
     *
     * Le binding imbriqué garantit déjà que le media appartient à la demande ;
     * ce contrôle y ajoute la collection, pour qu'une future collection sur le
     * même modèle ne devienne pas manipulable par ces routes.
     */
    private function assertFichierDeLaDemande(DemandeIntervention $demande, Media $media): void
    {
        abort_unless(
            $media->model_type === $demande->getMorphClass()
                && (int) $media->model_id === (int) $demande->getKey()
                && $media->collection_name === DemandeIntervention::COLLECTION_FICHIERS_JOINTS,
            404
        );
    }
}
